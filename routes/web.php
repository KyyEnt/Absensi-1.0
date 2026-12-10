<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\Superadmin\AdminSekolahController;
use App\Http\Controllers\Superadmin\LanggananController;
use App\Http\Controllers\Superadmin\BackupController;
use App\Http\Controllers\Superadmin\PengaturanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\IzinController;
use App\Http\Controllers\KartuRFIDController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ProfilSekolahController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\JurusanController;
use App\Http\Controllers\Superadmin\PesanController;
use App\Models\Paket;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $daftarPaket = Paket::orderBy('harga')->get();

    return view('beranda', compact('daftarPaket'));
})->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:admin,super_admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

        // Profil Sekolah
        Route::get('/profil-sekolah', [ProfilSekolahController::class, 'index'])->name('admin.profil-sekolah');
        Route::put('/profil-sekolah', [ProfilSekolahController::class, 'update'])->name('admin.profil-sekolah.update');

        // Absensi
        Route::get('/absensi', [AbsensiController::class, 'index'])->name('admin.absensi');

        // Kartu RFID
        Route::get('/kartu', [KartuRFIDController::class, 'index'])->name('admin.kartu-rfid');
        Route::post('/kartu/simpan', [KartuRFIDController::class, 'simpanRFID'])->name('admin.kartu.simpan');
        Route::get('/kartu-rfid/{id}/edit', [KartuRFIDController::class, 'edit'])->name('admin.kartu.edit');
        Route::put('/kartu-rfid/{id}/update', [KartuRFIDController::class, 'update'])->name('admin.kartu.update');
        Route::delete('/kartu-rfid/{id}/hapus', [KartuRFIDController::class, 'hapus'])->name('admin.kartu.hapus');
        Route::patch('/admin/kartu/{id_kartu}/nonaktifkan', [KartuRfidController::class, 'nonaktifkan'])->name('admin.kartu.nonaktifkan');

        // Laporan
        Route::get('/laporan', [LaporanController::class, 'index'])->name('admin.laporan');
        Route::get('/laporan/index', [LaporanController::class, 'index'])->name('admin.laporan.index');
        Route::get('/laporan/export-excel', [LaporanController::class, 'exportExcel'])->name('admin.laporan.export.excel');
        Route::get('/laporan/export-pdf', [LaporanController::class, 'exportPdf'])->name('admin.laporan.export.pdf');

        // Kelas (export, store, bulk siswa harus didaftarkan sebelum /kelas/{id})
        Route::get('/kelas', [KelasController::class, 'index'])->name('admin.kelas');
        Route::get('/kelas/export', [KelasController::class, 'export'])->name('admin.kelas.export');
        Route::post('/kelas', [KelasController::class, 'store'])->name('admin.kelas.store');
        Route::get('/kelas/{id}', [KelasController::class, 'show'])->whereNumber('id')->name('admin.kelas.show');
        Route::put('/kelas/{id}', [KelasController::class, 'update'])->whereNumber('id')->name('admin.kelas.update');
        Route::delete('/kelas/{id}', [KelasController::class, 'destroy'])->whereNumber('id')->name('admin.kelas.destroy');
        Route::post('/kelas/{id}/siswa/bulk', [KelasController::class, 'bulkStoreSiswa'])->whereNumber('id')->name('admin.kelas.siswa.bulk');
        Route::delete('/kelas/{id}/anggota/{idAnggotaKelas}', [KelasController::class, 'removeAnggota'])
            ->whereNumber(['id', 'idAnggotaKelas'])
            ->name('admin.kelas.anggota.destroy');
        Route::get('/kelasv2', fn() => redirect()->route('admin.kelas'))->name('admin.kelasv2');

        // Jurusan (dikelola dari halaman Kelas)
        Route::post('/jurusan', [JurusanController::class, 'store'])->name('admin.jurusan.store');
        Route::put('/jurusan/{id}', [JurusanController::class, 'update'])->whereNumber('id')->name('admin.jurusan.update');
        Route::delete('/jurusan/{id}', [JurusanController::class, 'destroy'])->whereNumber('id')->name('admin.jurusan.destroy');

        Route::get('/guru', [GuruController::class, 'index'])->name('admin.guru.index');
        Route::post('/guru', [GuruController::class, 'store'])->name('admin.guru.store');
        Route::put('/guru/{id}', [GuruController::class, 'update'])->whereNumber('id')->name('admin.guru.update');
        Route::delete('/guru/{id}', [GuruController::class, 'destroy'])->whereNumber('id')->name('admin.guru.destroy');
        Route::post('/guru/wali-kelas', [GuruController::class, 'assignWaliKelas'])->name('admin.guru.wali-kelas');

        Route::get('/izin', [IzinController::class, 'index'])->name('admin.izin.index');
        Route::post('/izin', [IzinController::class, 'store'])->name('admin.izin.store');
        Route::get('/izin/{id}/edit', [IzinController::class, 'edit'])->whereNumber('id')->name('admin.izin.edit');
        Route::patch('/izin/{id}/status', [IzinController::class, 'updateStatus'])->whereNumber('id')->name('admin.izin.status');
        Route::delete('/izin/{id}', [IzinController::class, 'destroy'])->whereNumber('id')->name('admin.izin.destroy');

        // Siswa CRUD (create harus sebelum /siswa/{id})
        Route::get('/siswa', [SiswaController::class, 'index'])->name('admin.siswa');
        Route::get('/siswa/create', [SiswaController::class, 'create'])->name('admin.siswa.create');
        Route::post('/siswa', [SiswaController::class, 'store'])->name('admin.siswa.store');
        Route::get('/siswa/{id}', [SiswaController::class, 'show'])->whereNumber('id')->name('admin.siswa.show');
        Route::get('/siswa/{id}/edit', [SiswaController::class, 'edit'])->whereNumber('id')->name('admin.siswa.edit');
        Route::put('/siswa/{id}', [SiswaController::class, 'update'])->whereNumber('id')->name('admin.siswa.update');
        Route::delete('/siswa/{id}', [SiswaController::class, 'destroy'])->whereNumber('id')->name('admin.siswa.destroy');
    });

    Route::middleware('role:super_admin')->prefix('superadmin')->group(function () {
        Route::get('/dashboard', fn() => view('superadmin.dashboard'))->name('superadmin.dashboard');

        // Admin Sekolah
        Route::get('/admin-sekolah', [AdminSekolahController::class, 'index'])->name('superadmin.admin-sekolah');
        Route::get('/admin-sekolah/create', [AdminSekolahController::class, 'create'])->name('superadmin.admin-sekolah.create');
        Route::post('/admin-sekolah', [AdminSekolahController::class, 'store'])->name('superadmin.admin-sekolah.store');
        Route::get('/admin-sekolah/{id}', [AdminSekolahController::class, 'show'])->name('superadmin.admin-sekolah.show');
        Route::delete('/admin-sekolah/{id}', [AdminSekolahController::class, 'destroy'])->name('superadmin.admin-sekolah.destroy');
        Route::get('/admin-sekolah/{id}/edit', [AdminSekolahController::class, 'edit'])->name('superadmin.admin-sekolah.edit');
        Route::put('/admin-sekolah/{id}', [AdminSekolahController::class, 'update'])->name('superadmin.admin-sekolah.update');

        // Langganan
        Route::get('/langganan', [LanggananController::class, 'index'])->name('superadmin.langganan');
        Route::get('/langganan/{id}', [LanggananController::class, 'show'])->name('superadmin.langganan.show');
        Route::get('/paket/create', [LanggananController::class, 'createPaket'])->name('superadmin.paket.create');
        Route::post('/paket', [LanggananController::class, 'storePaket'])->name('superadmin.paket.store');
        Route::get('/paket/{id}/edit', [LanggananController::class, 'editPaket'])->name('superadmin.paket.edit');
        Route::put('/paket/{id}', [LanggananController::class, 'updatePaket'])->name('superadmin.paket.update');
        Route::delete('/paket/{id}', [LanggananController::class, 'destroyPaket'])->name('superadmin.paket.destroy');

        // Log Sistem
        Route::get('/log', fn() => view('superadmin.log.index'))->name('superadmin.log');

        // Pesan Pendaftaran
        Route::get('/pesan', [PesanController::class, 'index'])->name('superadmin.pesan');
        Route::patch('/pesan/{id}/setujui', [PesanController::class, 'setujui'])->whereNumber('id')->name('superadmin.pesan.setujui');
        Route::patch('/pesan/{id}/tolak', [PesanController::class, 'tolak'])->whereNumber('id')->name('superadmin.pesan.tolak');

        // Pengaturan
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('superadmin.pengaturan');
        Route::put('/pengaturan/umum', [PengaturanController::class, 'updateUmum'])->name('superadmin.pengaturan.umum');
        Route::put('/pengaturan/profil', [PengaturanController::class, 'updateProfil'])->name('superadmin.pengaturan.profil');
        Route::put('/pengaturan/password', [PengaturanController::class, 'updatePassword'])->name('superadmin.pengaturan.password');
        Route::post('/pengaturan/backup', [BackupController::class, 'store'])->name('superadmin.backup.store');
        Route::get('/pengaturan/backup/{file}', [BackupController::class, 'download'])->name('superadmin.backup.download');
        Route::delete('/pengaturan/backup/{file}', [BackupController::class, 'destroy'])->name('superadmin.backup.destroy');
    });
});
