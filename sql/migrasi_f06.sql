-- F06: log koreksi manual status presensi.
-- Jalankan di phpMyAdmin: pilih database facepresensi, tab SQL, tempel, Go.
USE facepresensi;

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
