<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sekolah extends Model
{
    protected $table = 'sekolah';
    protected $primaryKey = 'id_sekolah';
    public $timestamps = false;

    protected $fillable = [
        'nama_sekolah',
        'npsn',
        'alamat_sekolah',
        'kontak',
        'status',
        'logo',
    ];

    public function admins(): HasMany
    {
        return $this->hasMany(Admin::class, 'id_sekolah', 'id_sekolah');
    }
}
