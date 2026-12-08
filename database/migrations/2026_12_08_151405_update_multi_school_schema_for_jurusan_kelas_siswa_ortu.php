<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Tambah kolom singkatan di tabel jurusan
        Schema::table('jurusan', function (Blueprint $table) {
            if (!Schema::hasColumn('jurusan', 'singkatan')) {
                $table->string('singkatan', 20)->nullable()->after('nama_jurusan');
            }
        });

        // 2. Pastikan kolom id_jurusan ada di tabel kelas
        Schema::table('kelas', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas', 'id_jurusan')) {
                $table->integer('id_jurusan')->nullable()->after('nama_kelas');
                $table->foreign('id_jurusan')
                    ->references('id_jurusan')
                    ->on('jurusan')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }
        });

        // 3. Ubah UNIQUE nis (dan nisn) pada siswa agar unik per id_sekolah
        Schema::table('siswa', function (Blueprint $table) {
            $table->dropUnique('nis');
            $table->unique(['id_sekolah', 'nis'], 'uq_siswa_sekolah_nis');

            if (Schema::hasColumn('siswa', 'nisn')) {
                $table->dropUnique('nisn');
                $table->unique(['id_sekolah', 'nisn'], 'uq_siswa_sekolah_nisn');
            }
        });

        // 4. Tambah kolom id_sekolah pada tabel orang_tua
        Schema::table('orang_tua', function (Blueprint $table) {
            if (!Schema::hasColumn('orang_tua', 'id_sekolah')) {
                $table->integer('id_sekolah')->nullable()->after('alamat_ortu');
                $table->foreign('id_sekolah')
                    ->references('id_sekolah')
                    ->on('sekolah')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orang_tua', function (Blueprint $table) {
            if (Schema::hasColumn('orang_tua', 'id_sekolah')) {
                $table->dropForeign(['id_sekolah']);
                $table->dropColumn('id_sekolah');
            }
        });

        Schema::table('siswa', function (Blueprint $table) {
            if (Schema::hasColumn('siswa', 'nisn')) {
                $table->dropUnique('uq_siswa_sekolah_nisn');
                $table->unique('nisn', 'nisn');
            }
            $table->dropUnique('uq_siswa_sekolah_nis');
            $table->unique('nis', 'nis');
        });

        Schema::table('kelas', function (Blueprint $table) {
            if (Schema::hasColumn('kelas', 'id_jurusan')) {
                $table->dropForeign(['id_jurusan']);
                $table->dropColumn('id_jurusan');
            }
        });

        Schema::table('jurusan', function (Blueprint $table) {
            if (Schema::hasColumn('jurusan', 'singkatan')) {
                $table->dropColumn('singkatan');
            }
        });
    }
};