<?php
/**
 * Information Retrieval (IR) Engine untuk Temu Kembali Arsip Cerdas BPMP Kaltim
 * Berdasarkan Metodologi Muhammad Fadhillah (TF-IDF & Okapi BM25)
 */

require_once __DIR__ . '/koneksi.php';

class IndonesianTextPreprocessor {
    private array $stopwordList = [
        'yang', 'di', 'ke', 'dari', 'pada', 'dalam', 'untuk', 'dengan', 'dan', 'atau',
        'ini', 'itu', 'juga', 'akan', 'tersebut', 'bila', 'oleh', 'tentang', 'sebagai',
        'surat', 'berkas', 'dokumen', 'hal', 'perihal', 'nomor', 'tahun', 'lampiran'
    ];

    public function preprocess(string $text): array {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);

        $tokens = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);

        $cleanTokens = [];
        foreach ($tokens as $token) {
            if (mb_strlen($token, 'UTF-8') >= 2 && !in_array($token, $this->stopwordList, true)) {
                $cleanTokens[] = $token;
            }
        }

        return $cleanTokens;
    }
}

class InformationRetrievalEngine {
    private mysqli $conn;
    private IndonesianTextPreprocessor $preprocessor;
    private float $k1 = 1.2;
    private float $b  = 0.75;

    public function __construct(mysqli $conn, float $k1 = 1.2, float $b = 0.75) {
        $this->conn = $conn;
        $this->preprocessor = new IndonesianTextPreprocessor();
        $this->k1 = $k1;
        $this->b  = $b;
    }

    public function search(string $query, int $unitFilter = 0, int $jraFilter = 0, string $statusFilter = '', string $algorithm = 'BM25'): array {
        $queryTokens = $this->preprocessor->preprocess($query);
        if (empty($queryTokens)) {
            return [];
        }

        $where = ["a.status_retensi != 'dimusnahkan'"];
        if ($unitFilter > 0) $where[] = "a.unit_kerja_id = " . $unitFilter;
        if ($jraFilter > 0)  $where[] = "a.jra_id = " . $jraFilter;
        if ($statusFilter !== '') $where[] = "a.status_retensi = '" . mysqli_real_escape_string($this->conn, $statusFilter) . "'";

        $sql = "SELECT a.id, a.nomor_naskah, a.judul_dokumen, a.catatan_metadata, a.tanggal_dokumen, 
                       a.status_retensi, a.versi_terakhir, uk.nama_unit, j.kode_klasifikasi, j.jenis_arsip
                FROM arsip a
                JOIN unit_kerja uk ON a.unit_kerja_id = uk.id
                JOIN klasifikasi_jra j ON a.jra_id = j.id
                WHERE " . implode(" AND ", $where);

        $res = mysqli_query($this->conn, $sql);
        $corpus = [];
        $docLengths = [];
        $totalDocLength = 0;

        while ($row = mysqli_fetch_assoc($res)) {
            $fullText = $row['nomor_naskah'] . ' ' . $row['judul_dokumen'] . ' ' . 
                        $row['nama_unit'] . ' ' . $row['kode_klasifikasi'] . ' ' . 
                        $row['jenis_arsip'] . ' ' . ($row['catatan_metadata'] ?? '');
            
            $tokens = $this->preprocessor->preprocess($fullText);
            $docLen = count($tokens);
            
            $corpus[$row['id']] = [
                'data'   => $row,
                'tokens' => $tokens,
                'length' => $docLen
            ];
            
            $docLengths[$row['id']] = $docLen;
            $totalDocLength += $docLen;
        }

        $N = count($corpus);
        if ($N === 0) return [];

        $avgdl = $totalDocLength / $N;

        $df = [];
        foreach ($queryTokens as $term) {
            $df[$term] = 0;
            foreach ($corpus as $docId => $docData) {
                if (in_array($term, $docData['tokens'], true)) {
                    $df[$term]++;
                }
            }
        }

        $results = [];

        foreach ($corpus as $docId => $docData) {
            $score = 0.0;
            $docTokens = $docData['tokens'];
            $D = $docData['length'];
            $tfCounts = array_count_values($docTokens);

            foreach ($queryTokens as $term) {
                $n_q = $df[$term] ?? 0;
                if ($n_q === 0) continue;

                $f_qD = $tfCounts[$term] ?? 0;
                if ($f_qD === 0) continue;

                if ($algorithm === 'BM25') {
                    $idf = log(($N - $n_q + 0.5) / ($n_q + 0.5) + 1.0);
                    $numerator   = $f_qD * ($this->k1 + 1.0);
                    $denominator = $f_qD + $this->k1 * (1.0 - $this->b + $this->b * ($D / $avgdl));
                    $score += $idf * ($numerator / $denominator);
                } else {
                    $idf = log($N / $n_q);
                    $tf  = 1 + log($f_qD);
                    $score += $tf * $idf;
                }
            }

            if ($score > 0) {
                $docInfo = $docData['data'];
                $docInfo['skor_relevansi'] = round($score, 4);
                $results[] = $docInfo;
            }
        }

        usort($results, fn($a, $b) => $b['skor_relevansi'] <=> $a['skor_relevansi']);

        return $results;
    }
}
