-- Alternatif migration: jalankan di phpMyAdmin pada database `absensi`
CREATE TABLE IF NOT EXISTS `pengaturan` (
  `kunci` varchar(100) NOT NULL,
  `nilai` text,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `pengaturan` (`kunci`, `nilai`, `updated_at`) VALUES
('email_notifikasi', 'no-reply@sekolah.com', NOW());
