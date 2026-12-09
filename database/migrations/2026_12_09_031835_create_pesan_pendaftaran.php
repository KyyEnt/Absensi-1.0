<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_pendaftaran', function (Blueprint $table) {
            $table->id('id_pesan');
            $table->string('nama_lengkap', 100);
            $table->string('email', 150);
            $table->string('password');
            $table->string('nama_sekolah', 150);
            $table->string('npsn', 20)->nullable();
            $table->string('no_telp', 20)->nullable();
            $table->text('alamat_sekolah')->nullable();
            $table->enum('status', ['pending', 'disetujui', 'ditolak'])->default('pending');
            $table->text('catatan_admin')->nullable();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_pendaftaran');
    }
};