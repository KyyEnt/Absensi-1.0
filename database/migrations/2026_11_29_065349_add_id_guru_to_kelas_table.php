<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->unsignedInteger('id_guru')->nullable()->after('id_sekolah');

            $table->foreign('id_guru', 'fk_kelas_guru')
                ->references('id_guru')
                ->on('guru')
                ->onDelete('set null')
                ->onUpdate('cascade');
        });

        // Migrasi data wali kelas yang sudah ada di anggota_kelas ke tabel kelas
        DB::statement('
            UPDATE kelas k
            SET k.id_guru = (
                SELECT MAX(ak.id_guru)
                FROM anggota_kelas ak
                WHERE ak.id_kelas = k.id_kelas
                  AND ak.id_guru IS NOT NULL
            )
        ');
    }

    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropForeign('fk_kelas_guru');
            $table->dropColumn('id_guru');
        });
    }
};