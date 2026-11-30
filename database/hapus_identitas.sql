-- Hapus data Identitas Aplikasi dari tabel pengaturan.
-- Jalankan di phpMyAdmin pada database `absensi`.
DELETE FROM `pengaturan`
WHERE `kunci` IN ('nama_aplikasi', 'nama_singkat', 'tagline');
