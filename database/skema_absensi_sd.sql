CREATE DATABASE IF NOT EXISTS db_absensi_sd
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_absensi_sd;

CREATE TABLE IF NOT EXISTS guru_staf (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nip_nuptk VARCHAR(20) NOT NULL UNIQUE,
  nama_lengkap VARCHAR(100) NOT NULL,
  kode_tugas VARCHAR(12) NOT NULL,
  kelas_ampu VARCHAR(20) NOT NULL DEFAULT '-',
  jam_wajib_mingguan INT NOT NULL DEFAULT 24,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS absensi_harian (
  id INT AUTO_INCREMENT PRIMARY KEY,
  guru_id INT NOT NULL,
  tanggal DATE NOT NULL,
  kode_status VARCHAR(6) NOT NULL,
  jam_tatap_muka INT NOT NULL DEFAULT 0,
  keterangan VARCHAR(200) DEFAULT NULL,
  dicatat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_guru_tanggal (guru_id, tanggal),
  CONSTRAINT fk_absensi_guru FOREIGN KEY (guru_id) REFERENCES guru_staf(id) ON DELETE CASCADE
);

INSERT INTO guru_staf (nip_nuptk, nama_lengkap, kode_tugas, kelas_ampu, jam_wajib_mingguan) VALUES
  ('198405122010012004', 'Siti Rahmawati, S.Pd.', 'G-KLS', 'Kelas 1A', 24),
  ('198709182014031002', 'Hendra Syahputra, S.Pd.', 'G-PJK', 'Kelas 1-6', 24),
  ('199003252019022005', 'Nurul Hidayah, S.Pd.I.', 'G-AGM', 'Kelas 1-6', 24),
  ('198211072009011003', 'Bambang Sutrisno, S.Pd.', 'G-KLS', 'Kelas 4B', 24),
  ('6544768669230112', 'Rina Marlina, A.Md.', 'G-STF', 'Tata Usaha', 0);

INSERT INTO absensi_harian (guru_id, tanggal, kode_status, jam_tatap_muka, keterangan) VALUES
  (1, CURDATE(), 'HDR', 6, 'Mengajar tematik pagi sesuai jadwal'),
  (2, CURDATE(), 'HDR', 4, 'Praktik olahraga kelas 3 dan 4'),
  (3, CURDATE(), 'DL', 4, 'Rapat MGMP PAI tingkat kecamatan'),
  (4, CURDATE(), 'IZN', 0, 'Izin urusan keluarga dengan surat pemberitahuan'),
  (5, CURDATE(), 'HDR', 0, 'Piket administrasi ruang tata usaha');
