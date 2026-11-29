<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KelasController extends Controller
{
    private const PER_PAGE = 10;

    private const TINGKAT = ['X', 'XI', 'XII'];

    /**
     * Role & id_sekolah pengguna yang sedang login.
     * Admin sekolah hanya boleh melihat kelas milik sekolahnya sendiri.
     */
    private function authContext(): array
    {
        $user = Auth::user();
        $role = $user?->role;
        $isSuperAdmin = in_array($role, ['super_admin', 'superadmin'], true);

        return [
            'isSuperAdmin' => $isSuperAdmin,
            'idSekolah'    => (int) ($user?->id_sekolah ?? 0),
        ];
    }

    /**
     * Menentukan tanggal default jika query `tanggal` tidak dikirim.
     * Jika hari ini belum ada data absensi, gunakan tanggal absensi terakhir bila ada.
     */
    private function resolveDefaultDate(array $ctx): string
    {
        $today = Carbon::today()->toDateString();

        $hasToday = Absensi::whereDate('waktu_absensi', $today)
            ->whereHas('anggotaKelas', function ($q) use ($ctx) {
                if (! $ctx['isSuperAdmin']) {
                    $q->where('id_sekolah', $ctx['idSekolah']);
                }
            })->exists();

        if ($hasToday) {
            return $today;
        }

        $latest = Absensi::whereHas('anggotaKelas', function ($q) use ($ctx) {
            if (! $ctx['isSuperAdmin']) {
                $q->where('id_sekolah', $ctx['idSekolah']);
            }
        })->max('waktu_absensi');

        return $latest ? Carbon::parse($latest)->toDateString() : $today;
    }

    /**
     * Validasi filter yang dipakai bersama oleh index() dan export().
     */
    private function validatedFilters(Request $request, array $ctx): array
    {
        $filters = $request->validate([
            'tanggal'    => ['nullable', 'date_format:Y-m-d'],
            'tingkat'    => ['nullable', Rule::in(self::TINGKAT)],
            'id_jurusan' => ['nullable', 'integer'],
            'urutan'     => ['nullable', Rule::in(['terendah', 'tertinggi', 'nama'])],
            'search'     => ['nullable', 'string', 'max:100'],
        ]);

        $filters['tanggal'] ??= $this->resolveDefaultDate($ctx);
        $filters['tingkat'] ??= 'X';
        $filters['urutan']  ??= 'nama';

        return $filters;
    }

    /**
     * Rekap kehadiran per kelas untuk satu tanggal.
     * - hadir : siswa aktif yang punya data tap RFID pada tanggal tersebut
     * - izin  : siswa aktif yang belum tap tetapi punya izin (Sakit/Izin/Dispensasi) berstatus
     *           Disetujui yang mencakup tanggal tersebut
     * - alpa  : sisanya
     */
    private function rekapKelas(array $filters, array $ctx): Collection
    {
        $tanggal = Carbon::parse($filters['tanggal']);
        $mulai   = $tanggal->copy()->startOfDay()->toDateTimeString();
        $akhir   = $tanggal->copy()->addDay()->startOfDay()->toDateTimeString();
        $hari    = $tanggal->toDateString();

        $sudahTap = 'EXISTS (SELECT 1 FROM absensi a
                             WHERE a.id_anggota_kelas = ak.id_anggota_kelas
                               AND a.waktu_absensi >= ? AND a.waktu_absensi < ?)';

        $punyaIzin = 'EXISTS (SELECT 1 FROM izin i
                              WHERE i.id_anggota_kelas = ak.id_anggota_kelas
                                AND i.status_izin = \'Disetujui\'
                                AND i.jenis_izin <> \'Alpha\'
                                AND ? BETWEEN i.tanggal_mulai AND i.tanggal_selesai)';

        $query = DB::table('kelas')
            ->leftJoin('anggota_kelas as ak', function ($join) use ($ctx) {
                $join->on('ak.id_kelas', '=', 'kelas.id_kelas');
                if (! $ctx['isSuperAdmin']) {
                    $join->where('ak.id_sekolah', '=', $ctx['idSekolah']);
                }
            })
            ->leftJoin('siswa as s', function ($join) {
                $join->on('s.id_siswa', '=', 'ak.id_siswa')
                    ->where('s.status_siswa', '=', 'Aktif');
            })
            ->leftJoin('jurusan', 'jurusan.id_jurusan', '=', 'ak.id_jurusan')
            ->select('kelas.id_kelas', 'kelas.nama_kelas', 'kelas.tingkat_kelas', 'kelas.angkatan')
            ->selectRaw('COUNT(DISTINCT CASE WHEN s.id_siswa IS NOT NULL THEN ak.id_anggota_kelas END) AS total')
            ->selectRaw('MAX(jurusan.nama_jurusan) AS nama_jurusan')
            ->selectRaw(
                "COUNT(DISTINCT CASE WHEN s.id_siswa IS NOT NULL AND {$sudahTap} THEN ak.id_anggota_kelas END) AS hadir",
                [$mulai, $akhir]
            )
            ->selectRaw(
                "COUNT(DISTINCT CASE WHEN s.id_siswa IS NOT NULL AND NOT {$sudahTap} AND {$punyaIzin} THEN ak.id_anggota_kelas END) AS izin",
                [$mulai, $akhir, $hari]
            )
            ->groupBy('kelas.id_kelas', 'kelas.nama_kelas', 'kelas.tingkat_kelas', 'kelas.angkatan');

        if (! $ctx['isSuperAdmin']) {
            $query->where('kelas.id_sekolah', $ctx['idSekolah']);
        }

        if (! empty($filters['tingkat'])) {
            $query->where('kelas.tingkat_kelas', $filters['tingkat']);
        }

        if (! empty($filters['id_jurusan'])) {
            $query->whereExists(function ($q) use ($filters, $ctx) {
                $q->selectRaw('1')
                    ->from('anggota_kelas as f')
                    ->whereColumn('f.id_kelas', 'kelas.id_kelas')
                    ->where('f.id_jurusan', $filters['id_jurusan']);

                if (! $ctx['isSuperAdmin']) {
                    $q->where('f.id_sekolah', $ctx['idSekolah']);
                }
            });
        }

        if (! empty($filters['search'])) {
            $query->where('kelas.nama_kelas', 'like', '%' . $filters['search'] . '%');
        }

        $sudahBerlangsung = $tanggal->lte(Carbon::today());

        $rows = $query->get()->map(function ($row) use ($sudahBerlangsung) {
            $row->total  = (int) $row->total;
            $row->hadir  = $sudahBerlangsung ? (int) $row->hadir : 0;
            $row->izin   = $sudahBerlangsung ? (int) $row->izin : 0;
            $row->alpa   = $sudahBerlangsung ? max($row->total - $row->hadir - $row->izin, 0) : 0;
            $row->persen = ($sudahBerlangsung && $row->total > 0)
                ? (int) round($row->hadir / $row->total * 100)
                : 0;

            return $row;
        });

        return match ($filters['urutan']) {
            'terendah'  => $rows->sortBy([['persen', 'asc'], ['nama_kelas', 'asc']])->values(),
            'tertinggi' => $rows->sortBy([['persen', 'desc'], ['nama_kelas', 'asc']])->values(),
            default     => $rows->sortBy('nama_kelas', SORT_NATURAL)->values(),
        };
    }

    private function jurusanList(array $ctx): Collection
    {
        return DB::table('jurusan')
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->orderBy('nama_jurusan')
            ->get();
    }

    public function index(Request $request)
    {
        $ctx     = $this->authContext();
        $filters = $this->validatedFilters($request, $ctx);
        $tanggal = Carbon::parse($filters['tanggal']);

        $semuaKelas = $this->rekapKelas($filters, $ctx);

        $ringkasan = [
            'kelas' => $semuaKelas->count(),
            'siswa' => $semuaKelas->sum('total'),
            'hadir' => $semuaKelas->sum('hadir'),
            'izin'  => $semuaKelas->sum('izin'),
            'alpa'  => $semuaKelas->sum('alpa'),
        ];
        $ringkasan['persen'] = $ringkasan['siswa'] > 0 && $tanggal->lte(Carbon::today())
            ? (int) round($ringkasan['hadir'] / $ringkasan['siswa'] * 100)
            : 0;

        $page = LengthAwarePaginator::resolveCurrentPage();
        $kelasList = new LengthAwarePaginator(
            $semuaKelas->forPage($page, self::PER_PAGE)->values(),
            $semuaKelas->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.kelas.indexv2', [
            'kelasList'    => $kelasList,
            'ringkasan'    => $ringkasan,
            'filters'      => $filters,
            'tanggal'      => $tanggal,
            'isHariIni'    => $tanggal->isToday(),
            'isMasaDepan'  => $tanggal->isFuture(),
            'jurusanList'  => $this->jurusanList($ctx),
            'sekolahList'  => $ctx['isSuperAdmin']
                ? DB::table('sekolah')->orderBy('nama_sekolah')->get()
                : collect(),
            'tingkatList'  => self::TINGKAT,
            'isSuperAdmin' => $ctx['isSuperAdmin'],
        ]);
    }

    public function store(Request $request)
    {
        $ctx = $this->authContext();

        $idSekolah = $ctx['isSuperAdmin']
            ? (int) $request->input('id_sekolah')
            : $ctx['idSekolah'];

        $validated = $request->validate([
            'nama_kelas' => [
                'required', 'string', 'max:50',
                Rule::unique('kelas', 'nama_kelas')->where('id_sekolah', $idSekolah),
            ],
            'tingkat_kelas' => ['required', Rule::in(self::TINGKAT)],
            'angkatan'      => ['nullable', 'string', 'max:10'],
            'id_sekolah'    => [Rule::requiredIf($ctx['isSuperAdmin']), 'nullable', 'exists:sekolah,id_sekolah'],
        ], [
            'nama_kelas.unique' => 'Nama kelas ini sudah terdaftar di sekolah Anda.',
        ]);

        if ($idSekolah <= 0) {
            return back()
                ->withErrors(['nama_kelas' => 'Akun Anda belum terhubung dengan sekolah mana pun.'])
                ->withInput()
                ->with('buka_modal_tambah', true);
        }

        DB::table('kelas')->insert([
            'nama_kelas'    => trim($validated['nama_kelas']),
            'tingkat_kelas' => $validated['tingkat_kelas'],
            'angkatan'      => $validated['angkatan'] ?? null,
            'id_sekolah'    => $idSekolah,
        ]);

        return redirect()
            ->route('admin.kelas')
            ->with('success', "Kelas {$validated['nama_kelas']} berhasil ditambahkan.");
    }

    public function show(Request $request, int $id)
    {
        $ctx = $this->authContext();

        $kelas = DB::table('kelas')
            ->where('id_kelas', $id)
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->first();

        abort_if(! $kelas, 404);

        $filters = $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $tanggal = Carbon::parse($filters['tanggal'] ?? $this->resolveDefaultDate($ctx));
        $mulai   = $tanggal->copy()->startOfDay()->toDateTimeString();
        $akhir   = $tanggal->copy()->addDay()->startOfDay()->toDateTimeString();
        $hari    = $tanggal->toDateString();
        $sudahBerlangsung = $tanggal->lte(Carbon::today());

        $siswa = DB::table('anggota_kelas as ak')
            ->join('siswa', 'siswa.id_siswa', '=', 'ak.id_siswa')
            ->leftJoin('jurusan', 'jurusan.id_jurusan', '=', 'ak.id_jurusan')
            ->leftJoin('guru', 'guru.id_guru', '=', 'ak.id_guru')
            ->where('ak.id_kelas', $id)
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('ak.id_sekolah', $ctx['idSekolah']))
            ->where('siswa.status_siswa', 'Aktif')
            ->select(
                'siswa.id_siswa',
                'siswa.nis',
                'siswa.nama_siswa',
                'siswa.jenis_kelamin',
                'jurusan.nama_jurusan',
                'guru.nama_guru',
                'ak.id_anggota_kelas'
            )
            ->selectSub(
                DB::table('absensi as a')
                    ->selectRaw('MIN(a.waktu_absensi)')
                    ->whereColumn('a.id_anggota_kelas', 'ak.id_anggota_kelas')
                    ->where('a.waktu_absensi', '>=', $mulai)
                    ->where('a.waktu_absensi', '<', $akhir),
                'waktu_masuk'
            )
            ->selectSub(
                DB::table('izin as i')
                    ->select('i.jenis_izin')
                    ->whereColumn('i.id_anggota_kelas', 'ak.id_anggota_kelas')
                    ->where('i.status_izin', 'Disetujui')
                    ->where('i.jenis_izin', '<>', 'Alpha')
                    ->whereRaw('? BETWEEN i.tanggal_mulai AND i.tanggal_selesai', [$hari])
                    ->limit(1),
                'jenis_izin'
            )
            ->orderBy('siswa.nama_siswa')
            ->get()
            ->map(function ($row) use ($sudahBerlangsung) {
                $row->status = match (true) {
                    ! $sudahBerlangsung        => 'belum_berlangsung',
                    $row->waktu_masuk !== null => 'hadir',
                    $row->jenis_izin !== null  => 'izin',
                    default                    => 'alpa',
                };

                return $row;
            });

        $ringkasan = [
            'total' => $siswa->count(),
            'hadir' => $siswa->where('status', 'hadir')->count(),
            'izin'  => $siswa->where('status', 'izin')->count(),
            'alpa'  => $siswa->where('status', 'alpa')->count(),
        ];

        return view('admin.kelas.show', [
            'kelas'     => $kelas,
            'siswa'     => $siswa,
            'ringkasan' => $ringkasan,
            'tanggal'   => $tanggal,
            'isHariIni' => $tanggal->isToday(),
            'jurusan'   => $siswa->pluck('nama_jurusan')->filter()->first(),
            'waliKelas' => $siswa->pluck('nama_guru')->filter()->first(),
        ]);
    }

    public function export(Request $request)
    {
        $ctx     = $this->authContext();
        $filters = $this->validatedFilters($request, $ctx);
        $rows    = $this->rekapKelas($filters, $ctx);
        $isHariIni = Carbon::parse($filters['tanggal'])->isToday();

        $namaFile = 'rekap-kelas-' . $filters['tanggal'] . '.csv';

        return response()->streamDownload(function () use ($rows, $filters, $isHariIni) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Tanggal', $filters['tanggal']], ';');
            fputcsv($out, [], ';');
            fputcsv($out, [
                'No', 'Nama Kelas', 'Jurusan', 'Jumlah Siswa', 'Hadir', 'Izin / Sakit',
                $isHariIni ? 'Belum Hadir' : 'Alpa', 'Kehadiran (%)',
            ], ';');

            foreach ($rows as $i => $row) {
                fputcsv($out, [
                    $i + 1, $row->nama_kelas, $row->nama_jurusan ?? '-', $row->total,
                    $row->hadir, $row->izin, $row->alpa, $row->persen,
                ], ';');
            }

            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}