<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paket extends Model
{
    protected $table = 'paket';
    protected $primaryKey = 'id_paket';
    public $timestamps = false;
    protected $fillable = ['nama_paket', 'batas_siswa', 'harga', 'periode'];

    // "bulan" / "tahun" untuk tampilan: Rp 250.000 / bulan
    public function getSatuanPeriodeAttribute(): string
    {
        return $this->periode === 'tahunan' ? 'tahun' : 'bulan';
    }

    // Durasi dalam bulan (berguna saat menghitung tanggal_berakhir langganan)
    public function getDurasiBulanAttribute(): int
    {
        return $this->periode === 'tahunan' ? 12 : 1;
    }
}
