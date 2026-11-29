<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Laporan extends Model
{
    protected $table = 'absensi';
    protected $primaryKey = 'id_absensi';
    public $timestamps = false;

    public const JENIS_LAPORAN = [
        ['id' => 'rekap_bulanan', 'label' => 'Rekap bulanan per kelas'],
        ['id' => 'rekap_siswa', 'label' => 'Rekap per siswa'],
        ['id' => 'keterlambatan', 'label' => 'Keterlambatan'],
        ['id' => 'ketidakhadiran', 'label' => 'Ketidakhadiran'],
        ['id' => 'rekap_semester', 'label' => 'Rekap semester'],
        ['id' => 'log_perangkat', 'label' => 'Log perangkat & Tap'],
    ];

    public static function resolveTanggalAcuan(int $idSekolah, bool $isSuperAdmin): string
    {
        $today = Carbon::today()->toDateString();

        $hasToday = DB::table('absensi as a')
            ->join('anggota_kelas as ak', 'a.id_anggota_kelas', '=', 'ak.id_anggota_kelas')
            ->whereDate('a.waktu_absensi', $today)
            ->when(! $isSuperAdmin && $idSekolah > 0, fn ($q) => $q->where('ak.id_sekolah', $idSekolah))
            ->exists();

        if ($hasToday) {
            return $today;
        }

        $latest = DB::table('absensi as a')
            ->join('anggota_kelas as ak', 'a.id_anggota_kelas', '=', 'ak.id_anggota_kelas')
            ->when(! $isSuperAdmin && $idSekolah > 0, fn ($q) => $q->where('ak.id_sekolah', $idSekolah))
            ->max('a.waktu_absensi');

        return $latest ? Carbon::parse($latest)->toDateString() : $today;
    }

    /**
     * Mengambil data rekap kehadiran per siswa dari database sesuai filter & id_sekolah.
     */
    public static function ambilDataLaporan(
        string $jenis,
        string $tanggalAcuan,
        ?string $idKelas,
        ?string $idJurusan,
        int $idSekolah,
        bool $isSuperAdmin
    ): Collection {
        $refDate = Carbon::parse($tanggalAcuan);

        if ($jenis === 'rekap_semester') {
            $bulan = (int) $refDate->format('n');
            if ($bulan >= 7) {
                $mulaiPeriode = $refDate->copy()->month(7)->startOfMonth();
                $akhirPeriode = $refDate->copy()->month(12)->endOfMonth();
            } else {
                $mulaiPeriode = $refDate->copy()->month(1)->startOfMonth();
                $akhirPeriode = $refDate->copy()->month(6)->endOfMonth();
            }
        } elseif (in_array($jenis, ['keterlambatan', 'ketidakhadiran', 'log_perangkat'], true)) {
            $mulaiPeriode = $refDate->copy()->startOfDay();
            $akhirPeriode = $refDate->copy()->endOfDay();
        } else {
            // rekap_bulanan & rekap_siswa: 1 bulan penuh dari tanggal acuan
            $mulaiPeriode = $refDate->copy()->startOfMonth();
            $akhirPeriode = $refDate->copy()->endOfMonth();
        }

        $startStr = $mulaiPeriode->toDateTimeString();
        $endStr   = $akhirPeriode->toDateTimeString();
        $startDay = $mulaiPeriode->toDateString();
        $endDay   = $akhirPeriode->toDateString();

        $query = DB::table('siswa as s')
            ->leftJoin('anggota_kelas as ak', function ($join) use ($idSekolah, $isSuperAdmin) {
                $join->on('s.id_siswa', '=', 'ak.id_siswa');
                if (! $isSuperAdmin && $idSekolah > 0) {
                    $join->where('ak.id_sekolah', '=', $idSekolah);
                }
            })
            ->leftJoin('kelas as k', 'ak.id_kelas', '=', 'k.id_kelas')
            ->leftJoin('jurusan as j', 'ak.id_jurusan', '=', 'j.id_jurusan')
            ->when(! $isSuperAdmin && $idSekolah > 0, fn ($q) => $q->where('s.id_sekolah', $idSekolah))
            ->when(! empty($idKelas), fn ($q) => $q->where('ak.id_kelas', (int) $idKelas))
            ->when(! empty($idJurusan), fn ($q) => $q->where('ak.id_jurusan', (int) $idJurusan))
            ->select(
                's.id_siswa',
                's.nis',
                's.nama_siswa',
                's.rfid_code',
                'ak.id_anggota_kelas',
                'k.nama_kelas',
                'j.nama_jurusan'
            )
            ->orderBy('k.nama_kelas')
            ->orderBy('s.nama_siswa');

        $rows = $query->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $anggotaIds = $rows->pluck('id_anggota_kelas')->filter()->unique()->values();

        // Ambil seluruh log absensi dalam rentang periode
        $absensiRows = $anggotaIds->isNotEmpty()
            ? DB::table('absensi')
                ->whereIn('id_anggota_kelas', $anggotaIds)
                ->whereBetween('waktu_absensi', [$startStr, $endStr])
                ->orderBy('waktu_absensi')
                ->get()
                ->groupBy('id_anggota_kelas')
            : collect();

        // Ambil izin/sakit yang disetujui & beririsan dengan rentang periode
        $izinRows = $anggotaIds->isNotEmpty()
            ? DB::table('izin')
                ->whereIn('id_anggota_kelas', $anggotaIds)
                ->where('status_izin', 'Disetujui')
                ->whereDate('tanggal_mulai', '<=', $endDay)
                ->whereDate('tanggal_selesai', '>=', $startDay)
                ->get()
                ->groupBy('id_anggota_kelas')
            : collect();

        $batasJamMasuk = '07:00:00';

        $mapped = $rows->map(function ($row) use (
            $absensiRows,
            $izinRows,
            $mulaiPeriode,
            $akhirPeriode,
            $batasJamMasuk,
            $jenis
        ) {
            $akId = $row->id_anggota_kelas;
            $logs = $akId ? ($absensiRows[$akId] ?? collect()) : collect();
            $izins = $akId ? ($izinRows[$akId] ?? collect()) : collect();

            // Kelompokkan absensi per hari untuk menghitung hari hadir
            $absenPerHari = $logs->groupBy(fn ($item) => Carbon::parse($item->waktu_absensi)->toDateString());
            $jumlahHadir = $absenPerHari->count();

            // Hitung jumlah tap terlambat (jika jam masuk > 07:00:00)
            $jumlahTerlambat = $absenPerHari->filter(function ($dayLogs) use ($batasJamMasuk) {
                $firstTap = $dayLogs->first();
                return $firstTap && Carbon::parse($firstTap->waktu_absensi)->format('H:i:s') > $batasJamMasuk;
            })->count();

            $tapTerakhir = $logs->last();
            $waktuTap = $tapTerakhir ? Carbon::parse($tapTerakhir->waktu_absensi)->format('H:i:s') : '-';

            // Hitung hari izin/sakit/dispensasi yang beririsan dengan rentang periode
            $hariIzinSakit = 0;
            $jenisIzinTerakhir = null;
            foreach ($izins as $izin) {
                $mulaiIzin = Carbon::parse($izin->tanggal_mulai)->max($mulaiPeriode->copy()->startOfDay());
                $selesaiIzin = Carbon::parse($izin->tanggal_selesai)->min($akhirPeriode->copy()->endOfDay());
                if ($mulaiIzin->lte($selesaiIzin)) {
                    $hariIzinSakit += $mulaiIzin->diffInDays($selesaiIzin) + 1;
                    $jenisIzinTerakhir = $izin->jenis_izin;
                }
            }

            // Estimasi hari efektif dalam periode (minimal 1 jika ada aktivitas)
            $hariEfektif = max(1, $jumlahHadir + $hariIzinSakit);
            $jumlahAlfa = max(0, $hariEfektif - $jumlahHadir - $hariIzinSakit);

            $persenHadir = $hariEfektif > 0
                ? (int) min(100, round(($jumlahHadir / $hariEfektif) * 100))
                : 0;

            if ($jenis === 'keterlambatan') {
                $keterangan = $jumlahTerlambat > 0
                    ? "Terlambat ({$jumlahTerlambat}x)"
                    : "Tepat Waktu ({$waktuTap})";
                $badgeType = $jumlahTerlambat > 0 ? 'warning' : 'success';
            } elseif ($jenis === 'ketidakhadiran') {
                if ($hariIzinSakit > 0) {
                    $keterangan = ($jenisIzinTerakhir ?? 'Izin/Sakit') . " ({$hariIzinSakit} hr)";
                    $badgeType = 'warning';
                } elseif ($jumlahHadir === 0) {
                    $keterangan = "Tidak Hadir ({$persenHadir}%)";
                    $badgeType = 'danger';
                } else {
                    $keterangan = "Hadir ({$persenHadir}%)";
                    $badgeType = 'success';
                }
            } elseif ($jenis === 'log_perangkat') {
                $kodeKartu = $row->rfid_code ?: 'Tanpa RFID';
                $keterangan = $logs->isNotEmpty()
                    ? "{$kodeKartu} • Tap {$waktuTap}"
                    : "{$kodeKartu} • Belum Tap";
                $badgeType = $logs->isNotEmpty() ? 'success' : 'danger';
            } else {
                if ($persenHadir >= 90) {
                    $keterangan = "Lengkap ({$persenHadir}%)";
                    $badgeType = 'success';
                } elseif ($persenHadir >= 75) {
                    $keterangan = "Cukup ({$persenHadir}%)";
                    $badgeType = 'warning';
                } else {
                    $keterangan = "Perlu Perhatian ({$persenHadir}%)";
                    $badgeType = 'danger';
                }
            }

            return [
                'id_siswa'         => $row->id_siswa,
                'nis'              => $row->nis,
                'nama_siswa'       => $row->nama_siswa,
                'nama_kelas'       => $row->nama_kelas ?? '-',
                'nama_jurusan'     => $row->nama_jurusan ?? '-',
                'hadir'            => $jumlahHadir,
                'izin_sakit'       => $hariIzinSakit,
                'alfa'             => $jumlahAlfa,
                'terlambat'        => $jumlahTerlambat,
                'waktu_tap'        => $waktuTap,
                'keterangan'       => $keterangan,
                'badge_type'       => $badgeType,
            ];
        });

        // Filter khusus untuk jenis laporan tertentu
        if ($jenis === 'keterlambatan') {
            return $mapped->filter(fn ($item) => $item['terlambat'] > 0)->values();
        }

        if ($jenis === 'ketidakhadiran') {
            return $mapped->filter(fn ($item) => $item['izin_sakit'] > 0 || $item['alfa'] > 0 || $item['hadir'] === 0)->values();
        }

        return $mapped->values();
    }
}