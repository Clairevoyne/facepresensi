-- FacePresensi - skema database (MySQL/MariaDB)
-- Jalankan: mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS facepresensi
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE facepresensi;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS log_koreksi, log_percobaan, pengajuan_izin, presensi, sesi_presensi,
  wajah_mahasiswa, jadwal, mata_kuliah, mahasiswa, dosen, kelas, prodi, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,            -- hasil password_hash()
  role ENUM('admin','dosen','mahasiswa','kaprodi') NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE prodi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE kelas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  prodi_id INT UNSIGNED NOT NULL,
  nama VARCHAR(50) NOT NULL,
  angkatan YEAR NOT NULL,
  FOREIGN KEY (prodi_id) REFERENCES prodi(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE mahasiswa (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  nim VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  kelas_id INT UNSIGNED NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Dosen juga dipakai untuk Kaprodi (role kaprodi di users, prodi_id menunjukkan prodinya)
CREATE TABLE dosen (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  nidn VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  prodi_id INT UNSIGNED NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (prodi_id) REFERENCES prodi(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE mata_kuliah (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  sks TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE jadwal (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mk_id INT UNSIGNED NOT NULL,
  kelas_id INT UNSIGNED NOT NULL,
  dosen_id INT UNSIGNED NOT NULL,
  hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  ruang VARCHAR(30) NOT NULL,
  FOREIGN KEY (mk_id) REFERENCES mata_kuliah(id) ON DELETE RESTRICT,
  FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE RESTRICT,
  FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE wajah_mahasiswa (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT UNSIGNED NOT NULL,
  descriptor JSON NOT NULL,                  -- array 5 descriptor, masing-masing 128 angka
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  consent_at DATETIME NOT NULL,              -- bukti persetujuan (UU PDP)
  tgl_daftar DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE sesi_presensi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  jadwal_id INT UNSIGNED NOT NULL,
  pertemuan_ke TINYINT UNSIGNED NOT NULL,
  dibuka DATETIME NOT NULL,
  ditutup DATETIME NULL,
  kode_rahasia CHAR(32) NOT NULL,            -- secret untuk menurunkan kode 6 digit (HMAC per 60 detik)
  status ENUM('terbuka','ditutup') NOT NULL DEFAULT 'terbuka',
  UNIQUE KEY uq_jadwal_pertemuan (jadwal_id, pertemuan_ke),
  FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE presensi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sesi_id INT UNSIGNED NOT NULL,
  mahasiswa_id INT UNSIGNED NOT NULL,
  status ENUM('Hadir','Terlambat','Izin','Sakit','Alpa') NOT NULL,
  waktu DATETIME NOT NULL,
  jarak_wajah DECIMAL(6,4) NULL,
  metode ENUM('wajah','manual') NOT NULL DEFAULT 'wajah',
  alasan_koreksi VARCHAR(255) NULL,          -- wajib diisi jika metode = manual
  dikoreksi_oleh INT UNSIGNED NULL,          -- users.id dosen yang mengoreksi
  UNIQUE KEY uq_sesi_mhs (sesi_id, mahasiswa_id),
  FOREIGN KEY (sesi_id) REFERENCES sesi_presensi(id) ON DELETE CASCADE,
  FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
  FOREIGN KEY (dikoreksi_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE pengajuan_izin (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT UNSIGNED NOT NULL,
  sesi_id INT UNSIGNED NOT NULL,
  jenis ENUM('Izin','Sakit') NOT NULL,
  bukti_file VARCHAR(255) NOT NULL,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
  FOREIGN KEY (sesi_id) REFERENCES sesi_presensi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE log_percobaan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT UNSIGNED NOT NULL,
  sesi_id INT UNSIGNED NOT NULL,
  hasil ENUM('cocok','tidak_cocok','kode_salah','sesi_tutup','rate_limit') NOT NULL,
  jarak_wajah DECIMAL(6,4) NULL,
  ip VARCHAR(45) NOT NULL,
  waktu DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rate (mahasiswa_id, waktu),
  FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
  FOREIGN KEY (sesi_id) REFERENCES sesi_presensi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F06: log koreksi manual status presensi (dosen)
CREATE TABLE IF NOT EXISTS log_koreksi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  presensi_id INT UNSIGNED NOT NULL,
  status_lama VARCHAR(10) NULL,
  status_baru ENUM('Hadir','Terlambat','Izin','Sakit','Alpa') NOT NULL,
  alasan VARCHAR(255) NOT NULL,
  oleh INT UNSIGNED NULL,                    -- users.id yang mengoreksi
  waktu DATETIME NOT NULL,
  KEY idx_presensi (presensi_id),
  FOREIGN KEY (presensi_id) REFERENCES presensi(id) ON DELETE CASCADE,
  FOREIGN KEY (oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
