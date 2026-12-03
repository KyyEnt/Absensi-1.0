<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Langganan extends Model
{
    protected $table = 'langganan';
    protected $primaryKey = 'id_langganan';
    public $timestamps = false;
    protected $fillable = ['id_sekolah', 'id_paket', 'tanggal_mulai', 'tanggal_berakhir', 'status'];

    protected $casts = [
        'tanggal_mulai'    => 'date',
        'tanggal_berakhir' => 'date',
    ];

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class, 'id_sekolah', 'id_sekolah');
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'id_paket', 'id_paket');
    }

    // Status yang ditampilkan: aktif / kadaluarsa / nonaktif
    public function getStatusTampilAttribute(): string
    {
        if ($this->status === 'nonaktif') {
            return 'nonaktif';
        }

        return $this->tanggal_berakhir->isPast() && ! $this->tanggal_berakhir->isToday()
            ? 'kadaluarsa'
            : 'aktif';
    }
}