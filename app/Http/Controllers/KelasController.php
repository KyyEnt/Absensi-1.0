<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
     * Mengambil singkatan dari objek jurusan (kolom singkatan jika ada, atau generate otomatis).
     */
    private function ekstrakSingkatanJurusan(object $jurusan): string
    {
        if (Schema::hasColumn('jurusan', 'singkatan') && ! empty(trim((string) ($jurusan->singkatan ?? '')))) {
            return mb_strtoupper(trim((string) $jurusan->singkatan));
        }

        $bagianUtama = explode('/', (string) $jurusan->nama_jurusan)[0];
        $kataPenghubung = [
            'dan', 'atau', 'serta', 'di', 'ke', 'dari',
            'yang', 'untuk', 'dengan', 'pada', 'dalam',
            'of', 'and', 'the', 'in',
        ];

        $kataList = preg_split('/\s+/u', trim($bagianUtama)) ?: [];
        $singkatan = '';

        foreach ($kataList as $kata) {
            $bersih = preg_replace('/[^a-zA-Z0-9]/u', '', $kata);
            if ($bersih === '' || in_array(mb_strtolower($bersih), $kataPenghubung, true)) {
                continue;
            }
            $singkatan .= mb_strtoupper(mb_substr($bersih, 0, 1));
        }

        return $singkatan !== '' ? $singkatan : 'JUR';
    }

    /**
     * Menentukan tanggal default jika query `tanggal` tidak dikirim.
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

        $hasKelasJurusan = Schema::hasColumn('kelas', 'id_jurusan');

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
            ->leftJoin('jurusan', function ($join) use ($hasKelasJurusan) {
                if ($hasKelasJurusan) {
                    $join->on('jurusan.id_jurusan', '=', DB::raw('COALESCE(kelas.id_jurusan, ak.id_jurusan)'));
                } else {
                    $join->on('jurusan.id_jurusan', '=', 'ak.id_jurusan');
                }
            })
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

        if ($hasKelasJurusan) {
            $query->addSelect('kelas.id_jurusan')->groupBy('kelas.id_jurusan');
        }

        if (! $ctx['isSuperAdmin']) {
            $query->where('kelas.id_sekolah', $ctx['idSekolah']);
        }

        if (! empty($filters['tingkat'])) {
            $query->where('kelas.tingkat_kelas', $filters['tingkat']);
        }

        if (! empty($filters['id_jurusan'])) {
            $query->where(function ($q) use ($filters, $ctx, $hasKelasJurusan) {
                if ($hasKelasJurusan) {
                    $q->where('kelas.id_jurusan', $filters['id_jurusan'])
                        ->orWhereExists(function ($sub) use ($filters, $ctx) {
                            $sub->selectRaw('1')
                                ->from('anggota_kelas as f')
                                ->whereColumn('f.id_kelas', 'kelas.id_kelas')
                                ->where('f.id_jurusan', $filters['id_jurusan']);
                            if (! $ctx['isSuperAdmin']) {
                                $sub->where('f.id_sekolah', $ctx['idSekolah']);
                            }
                        });
                } else {
                    $q->whereExists(function ($sub) use ($filters, $ctx) {
                        $sub->selectRaw('1')
                            ->from('anggota_kelas as f')
                            ->whereColumn('f.id_kelas', 'kelas.id_kelas')
                            ->where('f.id_jurusan', $filters['id_jurusan']);
                        if (! $ctx['isSuperAdmin']) {
                            $sub->where('f.id_sekolah', $ctx['idSekolah']);
                        }
                    });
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
            ->get()
            ->map(function ($item) {
                $item->singkatan_efektif = $this->ekstrakSingkatanJurusan($item);

                return $item;
            });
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

        $jurusanExistsRule = Rule::exists('jurusan', 'id_jurusan');
        if ($idSekolah > 0) {
            $jurusanExistsRule = $jurusanExistsRule->where('id_sekolah', $idSekolah);
        }

        $validated = $request->validate([
            'id_jurusan'    => ['required', $jurusanExistsRule],
            'tingkat_kelas' => ['required', Rule::in(self::TINGKAT)],
            'rombel'        => ['nullable', 'string', 'max:20'],
            'nama_kelas'    => [
                'nullable', 'string', 'max:50',
                Rule::unique('kelas', 'nama_kelas')->where('id_sekolah', $idSekolah),
            ],
            'angkatan'      => ['nullable', 'string', 'max:10'],
            'id_sekolah'    => [Rule::requiredIf($ctx['isSuperAdmin']), 'nullable', 'exists:sekolah,id_sekolah'],
        ], [
            'id_jurusan.required' => 'Jurusan wajib dipilih.',
            'id_jurusan.exists'   => 'Jurusan tidak ditemukan untuk sekolah ini.',
            'nama_kelas.unique'   => 'Nama kelas ini sudah terdaftar di sekolah Anda.',
        ]);

        if ($idSekolah <= 0) {
            return back()
                ->withErrors(['nama_kelas' => 'Akun Anda belum terhubung dengan sekolah mana pun.'])
                ->withInput()
                ->with('buka_modal_tambah', true);
        }

        $jurusan = DB::table('jurusan')
            ->where('id_jurusan', $validated['id_jurusan'])
            ->where('id_sekolah', $idSekolah)
            ->first();

        abort_if(! $jurusan, 404);

        $singkatan = $this->ekstrakSingkatanJurusan($jurusan);

        // Jika nama_kelas tidak diisi manual, susun otomatis dari tingkat + singkatan jurusan + rombel
        $namaKelas = trim((string) ($validated['nama_kelas'] ?? ''));
        if ($namaKelas === '') {
            $bagian = array_filter([
                trim((string) $validated['tingkat_kelas']),
                $singkatan,
                trim((string) ($validated['rombel'] ?? '')),
            ]);
            $namaKelas = implode(' ', $bagian);
        }

        $duplikatNama = DB::table('kelas')
            ->where('id_sekolah', $idSekolah)
            ->where('nama_kelas', $namaKelas)
            ->exists();

        if ($duplikatNama) {
            return back()
                ->withErrors(['nama_kelas' => "Nama kelas '{$namaKelas}' sudah terdaftar di sekolah ini."])
                ->withInput();
        }

        $insertData = [
            'nama_kelas'    => $namaKelas,
            'tingkat_kelas' => $validated['tingkat_kelas'],
            'angkatan'      => $validated['angkatan'] ?? null,
            'id_sekolah'    => $idSekolah,
        ];

        if (Schema::hasColumn('kelas', 'id_jurusan')) {
            $insertData['id_jurusan'] = (int) $jurusan->id_jurusan;
        }

        DB::table('kelas')->insert($insertData);

        return redirect()
            ->route('admin.kelas')
            ->with('success', "Kelas {$namaKelas} berhasil dibuat dengan jurusan {$jurusan->nama_jurusan}.");
    }

    public function show(Request $request, int $id)
    {
        $ctx = $this->authContext();
        $hasKelasJurusan = Schema::hasColumn('kelas', 'id_jurusan');

        $kelasQuery = DB::table('kelas')
            ->when($hasKelasJurusan, function ($q) {
                $q->leftJoin('jurusan', 'jurusan.id_jurusan', '=', 'kelas.id_jurusan')
                    ->addSelect('jurusan.nama_jurusan', 'jurusan.singkatan');
            })
            ->where('kelas.id_kelas', $id)
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('kelas.id_sekolah', $ctx['idSekolah']))
            ->select('kelas.*');

        $kelas = $kelasQuery->first();
        abort_if(! $kelas, 404);

        $siswa = DB::table('anggota_kelas as ak')
            ->join('siswa', 'siswa.id_siswa', '=', 'ak.id_siswa')
            ->leftJoin('jurusan', 'jurusan.id_jurusan', '=', 'ak.id_jurusan')
            ->leftJoin('guru', 'guru.id_guru', '=', 'ak.id_guru')
            ->where('ak.id_kelas', $id)
            ->where('ak.id_sekolah', $kelas->id_sekolah)
            ->select(
                'siswa.id_siswa',
                'siswa.nis',
                'siswa.nisn',
                'siswa.nama_siswa',
                'siswa.jenis_kelamin',
                'siswa.status_siswa',
                'siswa.no_telp',
                'jurusan.nama_jurusan',
                'guru.nama_guru',
                'ak.id_anggota_kelas'
            )
            ->orderBy('siswa.nama_siswa')
            ->get();

        $sudahMasukIds = $siswa->pluck('id_siswa')->all();

        $calonSiswa = DB::table('siswa')
            ->where('id_sekolah', $kelas->id_sekolah)
            ->when(! empty($sudahMasukIds), fn ($q) => $q->whereNotIn('id_siswa', $sudahMasukIds))
            ->orderBy('nama_siswa')
            ->get();

        $namaJurusanKelas = $kelas->nama_jurusan
            ?? $siswa->pluck('nama_jurusan')->filter()->first();

        return view('admin.kelas.show', [
            'kelas'      => $kelas,
            'siswa'      => $siswa,
            'calonSiswa' => $calonSiswa,
            'jurusan'    => $namaJurusanKelas,
            'waliKelas'  => $siswa->pluck('nama_guru')->filter()->first(),
        ]);
    }

    /**
     * Bulk insert banyak siswa ke dalam satu kelas sekaligus.
     */
    public function bulkStoreSiswa(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->authContext();

        $kelas = DB::table('kelas')
            ->where('id_kelas', $id)
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->first();

        abort_if(! $kelas, 404);

        $validated = $request->validate([
            'siswa_ids'   => ['required', 'array', 'min:1'],
            'siswa_ids.*' => ['integer'],
        ], [
            'siswa_ids.required' => 'Pilih minimal satu siswa untuk ditambahkan ke kelas.',
        ]);

        $idSekolah = (int) $kelas->id_sekolah;
        $requestedIds = collect($validated['siswa_ids'])
            ->map(fn ($val) => (int) $val)
            ->filter(fn ($val) => $val > 0)
            ->unique()
            ->values();

        // Pastikan hanya siswa yang terdaftar di sekolah yang sama dengan kelas
        $validSiswaIds = DB::table('siswa')
            ->where('id_sekolah', $idSekolah)
            ->whereIn('id_siswa', $requestedIds)
            ->pluck('id_siswa');

        if ($validSiswaIds->isEmpty()) {
            return back()->withErrors(['siswa_ids' => 'Tidak ada siswa valid dari sekolah ini yang dipilih.']);
        }

        // Hindari duplikasi jika siswa sudah menjadi anggota di kelas ini
        $existingIds = DB::table('anggota_kelas')
            ->where('id_kelas', $kelas->id_kelas)
            ->where('id_sekolah', $idSekolah)
            ->whereIn('id_siswa', $validSiswaIds)
            ->pluck('id_siswa')
            ->flip();

        $idJurusan = Schema::hasColumn('kelas', 'id_jurusan') ? ($kelas->id_jurusan ?? null) : null;

        $rowsToInsert = [];
        foreach ($validSiswaIds as $idSiswa) {
            if ($existingIds->has((int) $idSiswa)) {
                continue;
            }

            $rowsToInsert[] = [
                'id_kelas'   => (int) $kelas->id_kelas,
                'id_siswa'   => (int) $idSiswa,
                'id_jurusan' => $idJurusan,
                'id_sekolah' => $idSekolah,
                'id_guru'    => $kelas->id_guru ?? null,
            ];
        }

        if (empty($rowsToInsert)) {
            return back()->with('success', 'Semua siswa yang dipilih sudah terdaftar di kelas ini.');
        }

        DB::transaction(function () use ($rowsToInsert) {
            DB::table('anggota_kelas')->insert($rowsToInsert);
        });

        return back()->with('success', count($rowsToInsert) . " siswa berhasil ditambahkan ke kelas {$kelas->nama_kelas}.");
    }

    /**
     * Mengeluarkan siswa dari anggota kelas.
     */
    public function removeAnggota(int $idKelas, int $idAnggotaKelas): RedirectResponse
    {
        $ctx = $this->authContext();

        $kelas = DB::table('kelas')
            ->where('id_kelas', $idKelas)
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->first();

        abort_if(! $kelas, 404);

        DB::table('anggota_kelas')
            ->where('id_anggota_kelas', $idAnggotaKelas)
            ->where('id_kelas', $kelas->id_kelas)
            ->where('id_sekolah', $kelas->id_sekolah)
            ->delete();

        return back()->with('success', 'Siswa berhasil dikeluarkan dari kelas.');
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