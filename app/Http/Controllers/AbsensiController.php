<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\AnggotaKelas;
use App\Models\Izin;
use App\Models\Jurusan;
use App\Models\Kelas;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AbsensiController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $idSekolah = $user?->id_sekolah;
        $hasSchoolFilter = ! is_null($idSekolah) && (int) $idSekolah > 0;

        $filters = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'id_kelas' => ['nullable', 'integer', 'exists:kelas,id_kelas'],
            'id_jurusan' => ['nullable', 'integer', 'exists:jurusan,id_jurusan'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        // Jika user tidak memilih tanggal secara eksplisit, gunakan hari ini bila ada data,
        // atau fallback ke tanggal absensi terakhir agar data uji mudah terlihat.
        if (! empty($filters['tanggal'])) {
            $tanggal = $filters['tanggal'];
        } else {
            $today = Carbon::today()->toDateString();
            $hasToday = Absensi::whereDate('waktu_absensi', $today)
                ->whereHas('anggotaKelas', function ($q) use ($idSekolah, $hasSchoolFilter) {
                    if ($hasSchoolFilter) {
                        $q->where('id_sekolah', $idSekolah);
                    }
                })->exists();

            if ($hasToday) {
                $tanggal = $today;
            } else {
                $latest = Absensi::whereHas('anggotaKelas', function ($q) use ($idSekolah, $hasSchoolFilter) {
                    if ($hasSchoolFilter) {
                        $q->where('id_sekolah', $idSekolah);
                    }
                })->max('waktu_absensi');

                $tanggal = $latest ? Carbon::parse($latest)->toDateString() : $today;
            }
        }

        $kelasList = Kelas::query()
            ->when($hasSchoolFilter, fn ($q) => $q->where('id_sekolah', $idSekolah))
            ->orderBy('nama_kelas')
            ->get();

        $jurusanList = Jurusan::query()
            ->when($hasSchoolFilter, fn ($q) => $q->where('id_sekolah', $idSekolah))
            ->orderBy('nama_jurusan')
            ->get();

        $query = AnggotaKelas::query()
            ->when($hasSchoolFilter, fn ($q) => $q->where('id_sekolah', $idSekolah))
            ->whereHas('siswa', function ($q) {
                $q->where('status_siswa', 'Aktif');
            })
            ->with([
                'siswa',
                'kelas',
                'jurusan',
                'absensi' => function ($q) use ($tanggal) {
                    $q->whereDate('waktu_absensi', $tanggal)
                        ->orderBy('waktu_absensi', 'asc');
                },
            ]);

        if (! empty($filters['id_kelas'])) {
            $query->where('id_kelas', $filters['id_kelas']);
        }

        if (! empty($filters['id_jurusan'])) {
            $query->where('id_jurusan', $filters['id_jurusan']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->whereHas('siswa', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nis', 'like', "%{$search}%")
                        ->orWhere('nama_siswa', 'like', "%{$search}%");
                });
            });
        }

        $absensiData = $query->orderBy('id_anggota_kelas')->paginate(15)->withQueryString();

        // Ambil daftar izin yang aktif pada tanggal tersebut per id_anggota_kelas
        $anggotaIds = $absensiData->getCollection()->pluck('id_anggota_kelas');

        $izinByAnggota = Izin::query()
            ->whereIn('id_anggota_kelas', $anggotaIds)
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->orderByRaw("FIELD(status_izin, 'Disetujui', 'Pending', 'Ditolak')")
            ->get()
            ->groupBy('id_anggota_kelas');

        return view('admin.absensi', compact(
            'absensiData',
            'kelasList',
            'jurusanList',
            'tanggal',
            'izinByAnggota'
        ));
    }
}