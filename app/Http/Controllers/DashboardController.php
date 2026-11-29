<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\AnggotaKelas;
use App\Models\Izin;
use App\Models\Kelas;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $idSekolah = $user?->id_sekolah;

        // Rentang periode: '1d' (default), '7d', atau '30d'
        $periode = $request->get('periode', '1d');
        if (!in_array($periode, ['1d', '7d', '30d'])) {
            $periode = '1d';
        }

        $today = Carbon::today()->toDateString();

        // Tentukan tanggal akhir acuan: jika hari ini belum ada absensi untuk sekolah ini,
        // gunakan tanggal absensi terakhir agar data uji tetap terlihat saat dibuka.
        $latestAbsenDate = Absensi::whereHas('anggotaKelas', function ($q) use ($idSekolah) {
            if (!is_null($idSekolah) && (int) $idSekolah > 0) {
                $q->where('id_sekolah', $idSekolah);
            }
        })->max('waktu_absensi');

        $referenceDate = $latestAbsenDate
            ? Carbon::parse($latestAbsenDate)->startOfDay()
            : Carbon::parse($today)->startOfDay();

        // Jika hari ini memang sudah punya data absensi, pakai hari ini
        $hasTodayAbsen = Absensi::whereDate('waktu_absensi', $today)
            ->whereHas('anggotaKelas', function ($q) use ($idSekolah) {
                if (!is_null($idSekolah) && (int) $idSekolah > 0) {
                    $q->where('id_sekolah', $idSekolah);
                }
            })->exists();

        if ($hasTodayAbsen) {
            $referenceDate = Carbon::parse($today)->startOfDay();
        }

        if ($periode === '7d') {
            $startDate = (clone $referenceDate)->subDays(6)->startOfDay();
            $endDate = (clone $referenceDate)->endOfDay();
        } elseif ($periode === '30d') {
            $startDate = (clone $referenceDate)->subDays(29)->startOfDay();
            $endDate = (clone $referenceDate)->endOfDay();
        } else {
            $startDate = (clone $referenceDate)->startOfDay();
            $endDate = (clone $referenceDate)->endOfDay();
        }

        // Query dasar siswa sesuai sekolah admin yang login
        $siswaQuery = Siswa::where('status_siswa', 'Aktif');
        if (!is_null($idSekolah) && (int) $idSekolah > 0) {
            $siswaQuery->where('id_sekolah', $idSekolah);
        }
        $totalSiswa = (clone $siswaQuery)->count();

        // Query absensi dalam rentang waktu & sekolah terkait
        $absensiQuery = Absensi::whereBetween('waktu_absensi', [$startDate, $endDate])
            ->whereHas('anggotaKelas', function ($q) use ($idSekolah) {
                if (!is_null($idSekolah) && (int) $idSekolah > 0) {
                    $q->where('id_sekolah', $idSekolah);
                }
            });

        // Untuk 1 hari: hitung siswa unik yang hadir pada hari tersebut
        // Untuk multi-hari (7d/30d): total tap kehadiran pada rentang tersebut
        if ($periode === '1d') {
            $jumlahHadir = (clone $absensiQuery)
                ->distinct('id_anggota_kelas')
                ->count('id_anggota_kelas');
        } else {
            $jumlahHadir = (clone $absensiQuery)->count();
        }

        // Hitung izin/sakit yang disetujui & beririsan dengan rentang tanggal pada sekolah terkait
        $startDateOnly = $startDate->toDateString();
        $endDateOnly = $endDate->toDateString();

        $jumlahIzin = Izin::where('status_izin', 'Disetujui')
            ->whereIn('jenis_izin', ['Izin', 'Sakit', 'Dispensasi'])
            ->whereDate('tanggal_mulai', '<=', $endDateOnly)
            ->whereDate('tanggal_selesai', '>=', $startDateOnly)
            ->whereHas('anggotaKelas', function ($q) use ($idSekolah) {
                if (!is_null($idSekolah) && (int) $idSekolah > 0) {
                    $q->where('id_sekolah', $idSekolah);
                }
            })
            ->distinct('id_anggota_kelas')
            ->count('id_anggota_kelas');

        if ($periode === '1d') {
            $belumHadir = max(0, $totalSiswa - $jumlahHadir - $jumlahIzin);
        } else {
            $hariEfektif = $startDate->diffInDays($endDate) + 1;
            $expectedTotal = $totalSiswa * $hariEfektif;
            $belumHadir = max(0, $expectedTotal - $jumlahHadir - $jumlahIzin);
        }

        // Live Absen: data absensi terbaru pada rentang tanggal & sekolah terkait
        $liveAbsen = Absensi::with(['anggotaKelas.siswa', 'anggotaKelas.kelas'])
            ->whereBetween('waktu_absensi', [$startDate, $endDate])
            ->whereHas('anggotaKelas', function ($q) use ($idSekolah) {
                if (!is_null($idSekolah) && (int) $idSekolah > 0) {
                    $q->where('id_sekolah', $idSekolah);
                }
            })
            ->orderBy('waktu_absensi', 'desc')
            ->take(10)
            ->get();

        // Rekap Absen Kelas per sekolah yang login (menampilkan jumlah hadir & total anggota)
        $kelasList = Kelas::when(!is_null($idSekolah) && (int) $idSekolah > 0, function ($q) use ($idSekolah) {
                $q->where('id_sekolah', $idSekolah);
            })
            ->orderBy('nama_kelas')
            ->get();

        $rekapKelas = $kelasList->map(function ($kelas) use ($startDate, $endDate, $periode, $idSekolah) {
            $totalAnggota = AnggotaKelas::where('id_kelas', $kelas->id_kelas)
                ->when(!is_null($idSekolah) && (int) $idSekolah > 0, function ($q) use ($idSekolah) {
                    $q->where('id_sekolah', $idSekolah);
                })
                ->whereHas('siswa', function ($q) {
                    $q->where('status_siswa', 'Aktif');
                })
                ->count();

            $absenKelasQuery = Absensi::whereBetween('waktu_absensi', [$startDate, $endDate])
                ->whereHas('anggotaKelas', function ($q) use ($kelas, $idSekolah) {
                    $q->where('id_kelas', $kelas->id_kelas);
                    if (!is_null($idSekolah) && (int) $idSekolah > 0) {
                        $q->where('id_sekolah', $idSekolah);
                    }
                });

            $hadirKelas = $periode === '1d'
                ? $absenKelasQuery->distinct('id_anggota_kelas')->count('id_anggota_kelas')
                : $absenKelasQuery->count();

            $rasioLebar = $totalAnggota > 0
                ? min(100, (int) round(($hadirKelas / $totalAnggota) * 100))
                : 0;

            return [
                'nama_kelas' => $kelas->nama_kelas,
                'hadir' => $hadirKelas,
                'total' => $totalAnggota,
                'rasio_lebar' => $rasioLebar,
            ];
        });

        // Data Grafik Kehadiran (per slot 15 menit untuk 1d, atau per hari untuk 7d/30d)
        $chartLabels = [];
        $chartValues = [];

        if ($periode === '1d') {
            $slots = ['06:00', '06:15', '06:30', '06:45', '07:00', '07:15', '07:30'];
            $allDayAbsen = Absensi::whereBetween('waktu_absensi', [$startDate, $endDate])
                ->whereHas('anggotaKelas', function ($q) use ($idSekolah) {
                    if (!is_null($idSekolah) && (int) $idSekolah > 0) {
                        $q->where('id_sekolah', $idSekolah);
                    }
                })
                ->pluck('waktu_absensi');

            foreach ($slots as $slot) {
                [$jam, $menit] = explode(':', $slot);
                $slotStart = (clone $referenceDate)->setTime((int) $jam, (int) $menit, 0);
                $slotEnd = (clone $slotStart)->addMinutes(14)->endOfMinute();

                $countInSlot = $allDayAbsen->filter(function ($dt) use ($slotStart, $slotEnd) {
                    $parsed = Carbon::parse($dt);
                    return $parsed->between($slotStart, $slotEnd);
                })->count();

                $chartLabels[] = $slot;
                $chartValues[] = $countInSlot;
            }
        } else {
            $cursor = (clone $startDate)->startOfDay();
            $endCursor = (clone $endDate)->startOfDay();

            $absenByDate = Absensi::whereBetween('waktu_absensi', [$startDate, $endDate])
                ->whereHas('anggotaKelas', function ($q) use ($idSekolah) {
                    if (!is_null($idSekolah) && (int) $idSekolah > 0) {
                        $q->where('id_sekolah', $idSekolah);
                    }
                })
                ->get()
                ->groupBy(function ($item) {
                    return Carbon::parse($item->waktu_absensi)->toDateString();
                });

            while ($cursor->lte($endCursor)) {
                $tglKey = $cursor->toDateString();
                $chartLabels[] = $cursor->translatedFormat('d M');
                $chartValues[] = isset($absenByDate[$tglKey])
                    ? $absenByDate[$tglKey]->unique('id_anggota_kelas')->count()
                    : 0;
                $cursor->addDay();
            }
        }

        return view('admin.dashboard', compact(
            'periode',
            'referenceDate',
            'totalSiswa',
            'jumlahHadir',
            'jumlahIzin',
            'belumHadir',
            'liveAbsen',
            'rekapKelas',
            'chartLabels',
            'chartValues'
        ));
    }
}