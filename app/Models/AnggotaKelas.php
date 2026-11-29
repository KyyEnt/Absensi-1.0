<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggotaKelas extends Model
{
    protected $table = 'anggota_kelas';
    protected $primaryKey = 'id_anggota_kelas';
    public $timestamps = false;

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'id_jurusan', 'id_jurusan');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }

    public function absensi()
    {
        return $this->hasMany(Absensi::class, 'id_anggota_kelas', 'id_anggota_kelas');
    }

    public function izin()
    {
        return $this->hasMany(Izin::class, 'id_anggota_kelas', 'id_anggota_kelas');
    }
}