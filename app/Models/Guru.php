<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guru extends Model
{
    protected $table = 'guru';
    protected $primaryKey = 'id_guru';
    public $timestamps = false;

    protected $fillable = [
        'nip',
        'nama_guru',
        'no_telp',
        'email',
        'status_guru',
        'jenis_kelamin',
        'id_sekolah',
    ];

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class, 'id_sekolah', 'id_sekolah');
    }

    public function anggotaKelas()
    {
        return $this->hasMany(AnggotaKelas::class, 'id_guru', 'id_guru');
    }
}