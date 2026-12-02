<?php
/**
 * Rule-Based Reasoning Engine untuk Pemantauan JRA BPMP Kaltim
 * Berdasarkan Metodologi Tsabbit Nur Wahid (Permendikbudristek No. 20/2022)
 */

require_once __DIR__ . '/koneksi.php';

function evaluasi_status_jra(string $tanggalArsip, int $retensiAktifThn, int $retensiInaktifThn, string $nasibAkhir): array {
    $tglPemeriksaan = new DateTime();
    $tglPenciptaan  = new DateTime($tanggalArsip);

    $tglBatasInaktif = (clone $tglPenciptaan)->modify("+{$retensiAktifThn} years");
    $totalRetensiThn = $retensiAktifThn + $retensiInaktifThn;
    $tglBatasAkhir   = (clone $tglPenciptaan)->modify("+{$totalRetensiThn} years");

    $sisaHari = (int)$tglPemeriksaan->diff($tglBatasAkhir)->format('%r%a');

    if ($tglPemeriksaan < $tglBatasInaktif) {
        $statusInferensi = 'aktif';
        $keteranganRule  = "IF (TglPemeriksaan < BatasInaktif) THEN Status = AKTIF";
    } elseif ($tglPemeriksaan >= $tglBatasInaktif && $tglPemeriksaan < $tglBatasAkhir) {
        if ($sisaHari <= 30 && $sisaHari >= 0) {
            $statusInferensi = 'mendekati_akhir';
            $keteranganRule  = "IF (TglPemeriksaan >= BatasInaktif AND SisaHari <= 30) THEN Status = MENDEKATI_AKHIR";
        } else {
            $statusInferensi = 'inaktif';
            $keteranganRule  = "IF (TglPemeriksaan >= BatasInaktif AND TglPemeriksaan < BatasAkhir) THEN Status = INAKTIF";
        }
    } else {
        if ($nasibAkhir === 'permanen') {
            $statusInferensi = 'permanen';
            $keteranganRule  = "IF (TglPemeriksaan >= BatasAkhir AND Nasib = PERMANEN) THEN Status = PERMANEN";
        } else {
            $statusInferensi = 'siap_musnah';
            $keteranganRule  = "IF (TglPemeriksaan >= BatasAkhir AND Nasib = MUSNAH) THEN Status = SIAP_MUSNAH";
        }
    }

    return [
        'status_inferensi'    => $statusInferensi,
        'keterangan_rule'     => $keteranganRule,
        'tanggal_inaktif'     => $tglBatasInaktif->format('Y-m-d'),
        'tanggal_jatuh_tempo' => $tglBatasAkhir->format('Y-m-d'),
        'sisa_hari'           => $sisaHari
    ];
}

function jalankan_rule_based_jra(mysqli $conn): array {
    $diperbarui = 0;
    $logPembaruan = [];

    $sql = "SELECT a.id, a.nomor_naskah, a.tanggal_dokumen, a.status_retensi, 
                   j.retensi_aktif_tahun, j.retensi_inaktif_tahun, j.nasib_akhir
            FROM arsip a
            JOIN klasifikasi_jra j ON a.jra_id = j.id
            WHERE a.status_retensi != 'dimusnahkan'";

    $result = mysqli_query($conn, $sql);
    while ($r = mysqli_fetch_assoc($result)) {
        $eval = evaluasi_status_jra(
            $r['tanggal_dokumen'], 
            (int)$r['retensi_aktif_tahun'], 
            (int)$r['retensi_inaktif_tahun'], 
            $r['nasib_akhir']
        );

        $statusBaru = $eval['status_inferensi'];

        if ($r['status_retensi'] !== $statusBaru) {
            $arsipId = (int)$r['id'];
            $stmt = mysqli_prepare($conn, "UPDATE arsip SET status_retensi = ?, tanggal_inaktif = ?, tanggal_jatuh_tempo_akhir = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sssi", $statusBaru, $eval['tanggal_inaktif'], $eval['tanggal_jatuh_tempo'], $arsipId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            catat_audit($conn, 'JRA_SYNC', 'arsip', (string)$arsipId, "Rule-Based JRA: Transisi status {$r['nomor_naskah']} dari {$r['status_retensi']} ke {$statusBaru}. Rule: {$eval['keterangan_rule']}");
            
            $diperbarui++;
            $logPembaruan[] = "[#{$arsipId}] {$r['nomor_naskah']}: Status diubah ke " . strtoupper($statusBaru);
        }
    }

    return [
        'total_diperbarui' => $diperbarui,
        'log'              => $logPembaruan
    ];
}
