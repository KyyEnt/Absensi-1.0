<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Izin extends Model
{
    protected $table = 'izin';
    protected $primaryKey = 'id_izin';
    public $timestamps = false;

    protected $fillable = [
        'id_anggota_kelas',
        'tanggal_pengajuan',
        'tanggal_mulai',
        'tanggal_selesai',
        'jenis_izin',
        'status_izin',
        'catatan',
        'bukti_dokumen',
        'disetujui_oleh',
        'tgl_disetujui',
    ];

    public function anggotaKelas()
    {
        return $this->belongsTo(AnggotaKelas::class, 'id_anggota_kelas', 'id_anggota_kelas');
    }
}