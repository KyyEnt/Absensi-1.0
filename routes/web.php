<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KartuRFIDController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\ProfilSekolahController;
use App\Http\Controllers\SiswaController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('beranda'))->name('beranda');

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

        // Ubah nama rute di bawah ini agar sesuai dengan pemanggilan di app.blade.php
        Route::get('/absensi', [AbsensiController::class, 'index'])->name('admin.absensi');

        Route::get('/kartu', [KartuRFIDController::class, 'index'])->name('admin.kartu-rfid');
        Route::post('/kartu/simpan', [KartuRFIDController::class, 'simpanRFID'])->name('admin.kartu.simpan');

        Route::get('/laporan', function () { return view('admin.Laporan.index'); })->name('admin.laporan');

        // Kelas (export & store harus didaftarkan sebelum /kelas/{id})
        Route::get('/kelas', [KelasController::class, 'index'])->name('admin.kelas');
        Route::get('/kelas/export', [KelasController::class, 'export'])->name('admin.kelas.export');
        Route::post('/kelas', [KelasController::class, 'store'])->name('admin.kelas.store');
        Route::get('/kelas/{id}', [KelasController::class, 'show'])->whereNumber('id')->name('admin.kelas.show');
        Route::get('/kelasv2', fn () => redirect()->route('admin.kelas'))->name('admin.kelasv2');

        // Siswa CRUD
        Route::get('/siswa', [SiswaController::class, 'index'])->name('admin.siswa');
        Route::get('/siswa/create', [SiswaController::class, 'create'])->name('admin.siswa.create');
        Route::post('/siswa', [SiswaController::class, 'store'])->name('admin.siswa.store');
        Route::get('/siswa/{id}', [SiswaController::class, 'show'])->name('admin.siswa.show');
        Route::get('/siswa/{id}/edit', [SiswaController::class, 'edit'])->name('admin.siswa.edit');
        Route::put('/siswa/{id}', [SiswaController::class, 'update'])->name('admin.siswa.update');
        Route::delete('/siswa/{id}', [SiswaController::class, 'destroy'])->name('admin.siswa.destroy');
    });

    Route::middleware('role:super_admin')->prefix('superadmin')->group(function () {
        Route::get('/dashboard', function () { return view('superadmin.dashboard'); })->name('superadmin.dashboard');
        Route::get('/sekolah', function () { return view('superadmin.sekolah.index'); })->name('superadmin.sekolah');
        Route::get('/pengaturan', function () { return view('superadmin.pengaturan.index'); })->name('superadmin.pengaturan');
        Route::get('/log', function () { return view('superadmin.log.index'); })->name('superadmin.log');
    });
});