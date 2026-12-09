<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesanPendaftaran extends Model
{
    protected $table = 'pesan_pendaftaran';

    protected $primaryKey = 'id_pesan';

    protected $fillable = [
        'nama_lengkap',
        'email',
        'password',
        'nama_sekolah',
        'npsn',
        'no_telp',
        'alamat_sekolah',
        'status',
        'catatan_admin',
        'diproses_pada',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'diproses_pada' => 'datetime',
        ];
    }
}