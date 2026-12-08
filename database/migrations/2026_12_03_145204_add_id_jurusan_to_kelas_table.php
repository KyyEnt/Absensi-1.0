<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            // Buat kolom jika belum ada
            if (!Schema::hasColumn('kelas', 'id_jurusan')) {
                $table->integer('id_jurusan')->nullable()->after('id_sekolah');
            }
        });

        // Pastikan tipe data kolom id_jurusan di kelas persis INT (signed) seperti di tabel jurusan
        DB::statement('ALTER TABLE kelas MODIFY COLUMN id_jurusan INT NULL');

        // Tambahkan foreign key constraint
        Schema::table('kelas', function (Blueprint $table) {
            $table->foreign('id_jurusan', 'fk_kelas_jurusan')
                  ->references('id_jurusan')
                  ->on('jurusan')
                  ->onDelete('set null')
                  ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropForeign('fk_kelas_jurusan');
            if (Schema::hasColumn('kelas', 'id_jurusan')) {
                $table->dropColumn('id_jurusan');
            }
        });
    }
};