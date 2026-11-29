# 🏫 Sistem Informasi Absensi Sekolah Berbasis RFID

Aplikasi web manajemen kehadiran siswa berbasis **Laravel** yang terintegrasi dengan teknologi kartu **RFID**. Sistem ini dirancang untuk mendukung arsitektur *multi-tenant* (banyak sekolah dalam satu platform) dengan pemisahan hak akses antara **Superadmin** dan **Admin Sekolah**.

---

## ✨ Fitur Utama

### 1. Multi-Role & Multi-Sekolah (Multi-Tenant)
- **Superadmin**: Mengelola data induk sekolah, manajemen akun Admin Sekolah, pengaturan global, dan pemantauan log aktivitas sistem.
- **Admin Sekolah**: Mengelola operasional harian spesifik untuk sekolah masing-masing (data siswa, guru, kelas, kartu RFID, validasi izin, hingga cetak laporan).

### 2. Manajemen Data Master Akademik
- **Profil Sekolah**: Pengaturan identitas sekolah (NPSN, Nama Sekolah, Logo, dan Alamat).
- **Manajemen Jurusan & Kelas**: Pengelompokan kompetensi keahlian (contoh: RPL, TKJ, DKV, AKL, TKRO) serta pengelolaan rombongan belajar dan wali kelas.
- **Manajemen Data Guru**: Pencatatan data pendidik beserta status kepegawaian (PNS, PPPK, dll.).
- **Manajemen Data Siswa & Orang Tua**: Pendataan profil lengkap siswa (NIS, NISN, kontak) yang terelasi langsung dengan data orang tua/wali.

### 3. Integrasi Kartu RFID & Absensi Real-Time
- **Manajemen Kartu RFID**: Registrasi kode unik kartu RFID (`rfid_code`), pelacakan status kartu (`aktif`, `hilang`, `belum_dipasangkan`), serta pemasangan kartu ke profil siswa.
- **Pencatatan Kehadiran**: Rekam waktu kehadiran siswa secara otomatis berdasarkan pemindaian kartu RFID pada anggota kelas aktif.

### 4. Pengajuan & Validasi Perizinan
- Pengelolaan ketidakhadiran siswa dengan kategori **Sakit**, **Izin**, **Dispensasi**, dan **Alpha**.
- Dukungan unggah bukti dokumen (surat dokter/surat keterangan) serta alur persetujuan (`Pending`, `Disetujui`, `Ditolak`) oleh Admin Sekolah.

### 5. Dashboard & Laporan Rekapitulasi
- **Dashboard Analitik**: Ringkasan statistik kehadiran harian dan aktivitas sekolah.
- **Laporan Absensi**: Rekapitulasi data kehadiran dan ketidakhadiran siswa berdasarkan periode dan kelas.

---

## 🛠️ Teknologi yang Digunakan

- **Backend**: PHP 8.2+ & Laravel Framework
- **Frontend**: Blade Templating Engine, Tailwind CSS, Vite
- **Database**: MySQL 8.0+
- **Testing**: PHPUnit

---

## 🗄️ Struktur Database

Database utama (`absensi_`) menggunakan *engine* InnoDB dengan relasi integritas referensial (*Foreign Keys*). Berikut adalah ringkasan tabel utamanya:

| Nama Tabel | Deskripsi |
| :--- | :--- |
| `users` & `admin` | Menyimpan kredensial autentikasi pengguna beserta peran (`super_admin` / `admin_sekolah`) dan relasi ke sekolah. |
| `sekolah` | Menyimpan informasi profil instansi sekolah (`nama_sekolah`, `npsn`, `logo`, `alamat_sekolah`). |
| `guru` | Data tenaga pengajar beserta NIP, kontak, dan status kepegawaian. |
| `jurusan` | Daftar kompetensi keahlian/jurusan yang tersedia di sekolah. |
| `kelas` | Daftar kelas berdasarkan tingkat (`X`, `XI`, `XII`) dan tahun angkatan. |
| `orang_tua` | Data kontak dan alamat orang tua/wali siswa. |
| `siswa` | Data induk siswa yang terhubung dengan `sekolah`, `orang_tua`, dan `rfid_code`. |
| `anggota_kelas` | Tabel relasi (*pivot*) yang menghubungkan `siswa`, `kelas`, `jurusan`, `guru` (wali kelas), dan `sekolah`. |
| `kartu_rfid` | Inventaris nomor seri kartu RFID beserta status penggunaannya. |
| `absensi` | Log transaksi waktu kehadiran (`waktu_absensi`) yang merujuk pada `id_anggota_kelas`. |
| `izin` | Data pengajuan izin/sakit/dispensasi siswa beserta path file dokumen dan status persetujuan. |

---

## 📂 Struktur Direktori Penting

```text
Absensi-1.0-main/
├── app/
│   ├── Enums/Role.php                  # Definisi Role pengguna
│   ├── Http/
│   │   ├── Controllers/                # Logika bisnis (Absensi, Siswa, Guru, Kelas, RFID, Izin, Laporan)
│   │   │   └── Superadmin/             # Controller khusus manajemen admin sekolah
│   │   └── Middleware/RoleMiddleware.php # Proteksi hak akses berbasis role
│   └── Models/                         # Model Eloquent untuk setiap tabel database
├── database/
│   ├── migrations/                     # Skema migrasi bawaan Laravel & pembaruan tabel
│   └── seeders/                        # Seeder awal (SuperAdminSeeder)
├── resources/views/
│   ├── admin/                          # Antarmuka dashboard & manajemen untuk Admin Sekolah
│   ├── auth/                           # Halaman Login & Register
│   ├── layouts/                        # Template layout utama (app, app_admin, auth)
│   └── superadmin/                     # Antarmuka manajemen untuk Superadmin
└── routes/web.php                      # Definisi seluruh rute aplikasi web
```

---

## 🚀 Panduan Instalasi & Konfigurasi

Ikuti langkah-langkah berikut untuk menjalankan proyek ini di lingkungan lokal (*local development*):

### 1. Prasyarat Sistem
- PHP >= 8.2
- Composer
- Node.js & NPM
- MySQL / MariaDB

### 2. Clone & Instal Dependensi
Ekstrak proyek atau masuk ke direktori proyek, lalu instal dependensi PHP dan JavaScript:
```bash
cd Absensi-1.0-main
composer install
npm install
```

### 3. Konfigurasi Environment
Salin file `.env.example` menjadi `.env` dan buat *application key*:
```bash
cp .env.example .env
php artisan key:generate
```

Buka file `.env` dan sesuaikan konfigurasi koneksi database Anda:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=absensi_
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Import Database
Karena skema tabel utama tersedia dalam file dump SQL, silakan buat database baru bernama `absensi_` di MySQL/phpMyAdmin, lalu impor file `absensi_ (1).sql` ke dalam database tersebut.

*(Opsional)* Buat *symbolic link* untuk penyimpanan file publik (seperti bukti dokumen izin dan logo sekolah):
```bash
php artisan storage:link
```

### 5. Kompilasi Aset & Jalankan Server
Jalankan kompilasi aset frontend dan server lokal Laravel:
```bash
npm run build
php artisan serve
```
Aplikasi dapat diakses melalui browser di alamat: `http://127.0.0.1:8000`

---

## 🔑 Akun Default (Berdasarkan Data Awal SQL)

Berikut adalah akun yang tersedia pada tabel `users` di dalam dump database untuk keperluan pengujian:

| Peran (Role) | Email | Password Default | Keterangan |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `superadmin@gmail.com` | `password` *(sesuaikan dengan hash/seeder)* | Akses penuh manajemen sekolah & sistem |
| **Admin Sekolah** | `adis@gmail.com` | `password` *(sesuaikan dengan hash/seeder)* | Akses untuk admin khusus 1 sekolah  |

> **Catatan Keamanan:** Segera ubah kata sandi default dan pastikan konfigurasi `APP_DEBUG=false` sebelum menerapkan aplikasi ke lingkungan produksi (*production*).