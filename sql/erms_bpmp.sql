-- Skema Database MySQL (3NF) - ERMS BPMP Kaltim
CREATE DATABASE IF NOT EXISTS erms_bpmp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE erms_bpmp;

-- 1. Tabel Unit Kerja (12 Unit Kerja BPMP Provinsi Kaltim)
CREATE TABLE IF NOT EXISTS unit_kerja (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_folder VARCHAR(30) NOT NULL UNIQUE,
    kode_unit VARCHAR(20) NOT NULL,
    nama_unit VARCHAR(120) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO unit_kerja (kode_folder, kode_unit, nama_unit) VALUES
('paud', 'UK-01', 'Tim Kerja PAUD'),
('sd', 'UK-02', 'Tim Kerja SD'),
('smp', 'UK-03', 'Tim Kerja SMP'),
('sma', 'UK-04', 'Tim Kerja SMA'),
('keuangan', 'UK-05', 'Tim Kerja Keuangan'),
('bmn', 'UK-06', 'Tim Kerja BMN'),
('sdm', 'UK-07', 'Tim Kerja SDM'),
('tatalaksana', 'UK-08', 'Tim Kerja Tata Laksana'),
('rumahtangga', 'UK-09', 'Tim Kerja Kerumahtanggaan'),
('persuratan', 'UK-10', 'Tim Kerja Persuratan & Kearsipan'),
('perencanaan', 'UK-11', 'Tim Kerja Perencanaan & Evaluasi'),
('publikasi', 'UK-12', 'Tim Kerja Publikasi & Komunikasi')
ON DUPLICATE KEY UPDATE nama_unit=VALUES(nama_unit);

-- 2. Tabel Pengguna & RBAC
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nip VARCHAR(30) DEFAULT NULL,
    nama_lengkap VARCHAR(120) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin_sistem', 'arsiparis', 'operator_unit', 'pimpinan') NOT NULL,
    unit_kerja_id INT DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (unit_kerja_id) REFERENCES unit_kerja(id) ON DELETE SET NULL
);

INSERT INTO users (nip, nama_lengkap, username, password_hash, role, unit_kerja_id) VALUES
('199001012020011001', 'Administrator Sistem ERMS', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin_sistem', 10),
('199205122019032002', 'Arsiparis BPMP Kaltim', 'arsiparis', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'arsiparis', 10),
('199508172022011003', 'Operator Persuratan & Kearsipan', 'op_persuratan', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'operator_unit', 10),
('198803102015021004', 'Operator Keuangan', 'op_keuangan', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'operator_unit', 5),
('197804202005011005', 'Kepala / Pimpinan BPMP Kaltim', 'pimpinan', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pimpinan', NULL)
ON DUPLICATE KEY UPDATE nama_lengkap=VALUES(nama_lengkap);

-- 3. Tabel Klasifikasi & JRA (Permendikbudristek No. 20 Tahun 2022)
CREATE TABLE IF NOT EXISTS klasifikasi_jra (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_klasifikasi VARCHAR(30) NOT NULL UNIQUE,
    jenis_arsip VARCHAR(200) NOT NULL,
    kategori_naskah VARCHAR(100) DEFAULT 'Umum',
    retensi_aktif_tahun INT NOT NULL DEFAULT 1,
    retensi_inaktif_tahun INT NOT NULL DEFAULT 2,
    nasib_akhir ENUM('permanen', 'musnah') NOT NULL DEFAULT 'musnah',
    dasar_hukum VARCHAR(120) DEFAULT 'Permendikbudristek No. 20 Tahun 2022'
);

INSERT INTO klasifikasi_jra (kode_klasifikasi, jenis_arsip, kategori_naskah, retensi_aktif_tahun, retensi_inaktif_tahun, nasib_akhir) VALUES
('PR.01.01', 'Rencana Strategis (RENSTRA) & Kebijakan Program', 'Perencanaan', 2, 3, 'permanen'),
('KU.02.01', 'Dokumen Pelaksanaan & Pertanggungjawaban Anggaran', 'Keuangan', 1, 4, 'musnah'),
('LK.01.01', 'Pengelolaan Barang Milik Negara (BMN) & Penetapan Status', 'BMN', 2, 3, 'permanen'),
('KA.00.01', 'Surat Keputusan, Surat Tugas & Persuratan Kedinasan', 'Persuratan', 1, 2, 'musnah'),
('HM.01.01', 'Dokumentasi Kegiatan, Publikasi & Evaluasi Mutu', 'Publikasi & Mutu', 1, 2, 'permanen')
ON DUPLICATE KEY UPDATE jenis_arsip=VALUES(jenis_arsip);

-- 4. Tabel Arsip Utama
CREATE TABLE IF NOT EXISTS arsip (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_naskah VARCHAR(100) NOT NULL,
    judul_dokumen VARCHAR(255) NOT NULL,
    tanggal_dokumen DATE NOT NULL,
    unit_kerja_id INT NOT NULL,
    jra_id INT NOT NULL,
    tingkat_perkembangan ENUM('Asli', 'Salinan', 'Tembusan', 'Fotokopi') NOT NULL DEFAULT 'Asli',
    jumlah_lembar INT NOT NULL DEFAULT 1,
    catatan_metadata TEXT DEFAULT NULL,
    tanggal_inaktif DATE NOT NULL,
    tanggal_jatuh_tempo_akhir DATE NOT NULL,
    status_retensi ENUM('aktif', 'inaktif', 'mendekati_akhir', 'siap_musnah', 'permanen', 'dimusnahkan') NOT NULL DEFAULT 'aktif',
    versi_terakhir INT NOT NULL DEFAULT 1,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (unit_kerja_id) REFERENCES unit_kerja(id),
    FOREIGN KEY (jra_id) REFERENCES klasifikasi_jra(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- 5. Tabel Versi Berkas Dokumen (v1, v2, dst.) + SHA-256
CREATE TABLE IF NOT EXISTS arsip_versi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    arsip_id INT NOT NULL,
    nomor_versi INT NOT NULL,
    nama_file_asli VARCHAR(255) NOT NULL,
    path_file VARCHAR(255) NOT NULL,
    ukuran_byte BIGINT NOT NULL,
    sha256_hash CHAR(64) NOT NULL,
    catatan_revisi VARCHAR(255) DEFAULT 'Unggahan awal',
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (arsip_id) REFERENCES arsip(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

-- 6. Tabel Log Verifikasi Integritas SHA-256
CREATE TABLE IF NOT EXISTS hash_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    arsip_id INT NOT NULL,
    versi_id INT NOT NULL,
    expected_hash CHAR(64) NOT NULL,
    computed_hash CHAR(64) NOT NULL,
    status_integritas ENUM('VALID', 'TAMPERED') NOT NULL,
    checked_by INT NOT NULL,
    checked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (arsip_id) REFERENCES arsip(id) ON DELETE CASCADE,
    FOREIGN KEY (versi_id) REFERENCES arsip_versi(id) ON DELETE CASCADE,
    FOREIGN KEY (checked_by) REFERENCES users(id)
);

-- 7. Tabel Immutable Audit Trail (ISO 15489)
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    username VARCHAR(60) DEFAULT 'system',
    role_name VARCHAR(40) DEFAULT 'system',
    aksi ENUM('LOGIN', 'LOGOUT', 'UPLOAD', 'VIEW', 'UPDATE', 'DOWNLOAD', 'DELETE', 'VERIFY_HASH', 'JRA_SYNC', 'MUSNAHKAN') NOT NULL,
    target_tipe VARCHAR(50) NOT NULL,
    target_id VARCHAR(50) DEFAULT NULL,
    keterangan TEXT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
