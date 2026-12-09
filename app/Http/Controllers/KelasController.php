<?php

namespace App\Http\Controllers;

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
     * Validasi filter yang dipakai bersama oleh index() dan export().
     */
    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'tingkat'    => ['nullable', Rule::in(self::TINGKAT)],
            'id_jurusan' => ['nullable', 'integer'],
            'urutan'     => ['nullable', Rule::in(['nama', 'jumlah_siswa', 'jurusan'])],
            'search'     => ['nullable', 'string', 'max:100'],
        ]);

        if (! $request->has('tingkat')) {
            $filters['tingkat'] = 'X';
        } elseif (($filters['tingkat'] ?? '') === '') {
            $filters['tingkat'] = null;
        }

        $filters['urutan'] ??= 'nama';

        return $filters;
    }

    /**
     * Mengambil informasi kelas: jurusan, wali kelas, dan jumlah siswa aktif.
     */
    private function daftarKelas(array $filters, array $ctx): Collection
    {
        $hasKelasJurusan = Schema::hasColumn('kelas', 'id_jurusan');
        $hasKelasRombel  = Schema::hasColumn('kelas', 'rombel');
        $hasKelasGuru    = Schema::hasColumn('kelas', 'id_guru');
        $hasGuruTabel    = Schema::hasTable('guru');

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
            });

        if ($hasGuruTabel && $hasKelasGuru) {
            $query->leftJoin('guru as g_kelas', 'g_kelas.id_guru', '=', 'kelas.id_guru');
        }
        if ($hasGuruTabel && Schema::hasColumn('anggota_kelas', 'id_guru')) {
            $query->leftJoin('guru as g_ak', 'g_ak.id_guru', '=', 'ak.id_guru');
        }

        $query->select(
            'kelas.id_kelas',
            'kelas.id_sekolah',
            'kelas.nama_kelas',
            'kelas.tingkat_kelas',
            'kelas.angkatan'
        )
            ->selectRaw('COUNT(DISTINCT CASE WHEN s.id_siswa IS NOT NULL THEN ak.id_anggota_kelas END) AS jumlah_siswa')
            ->selectRaw('MAX(jurusan.id_jurusan) AS relasi_id_jurusan')
            ->selectRaw('MAX(jurusan.nama_jurusan) AS nama_jurusan')
            ->groupBy('kelas.id_kelas', 'kelas.id_sekolah', 'kelas.nama_kelas', 'kelas.tingkat_kelas', 'kelas.angkatan');

        if ($hasKelasJurusan) {
            $query->addSelect('kelas.id_jurusan')->groupBy('kelas.id_jurusan');
        }

        if ($hasKelasRombel) {
            $query->addSelect('kelas.rombel')->groupBy('kelas.rombel');
        }

        if ($hasGuruTabel && $hasKelasGuru && Schema::hasColumn('anggota_kelas', 'id_guru')) {
            $query->addSelect('kelas.id_guru')
                ->selectRaw('COALESCE(MAX(g_kelas.nama_guru), MAX(g_ak.nama_guru)) AS nama_guru')
                ->groupBy('kelas.id_guru');
        } elseif ($hasGuruTabel && $hasKelasGuru) {
            $query->addSelect('kelas.id_guru')
                ->selectRaw('MAX(g_kelas.nama_guru) AS nama_guru')
                ->groupBy('kelas.id_guru');
        } elseif ($hasGuruTabel && Schema::hasColumn('anggota_kelas', 'id_guru')) {
            $query->selectRaw('NULL AS id_guru')
                ->selectRaw('MAX(g_ak.nama_guru) AS nama_guru');
        } else {
            $query->selectRaw('NULL AS id_guru')
                ->selectRaw('NULL AS nama_guru');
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
            $keyword = '%' . trim((string) $filters['search']) . '%';
            $query->where(function ($q) use ($keyword, $hasGuruTabel, $hasKelasGuru) {
                $q->where('kelas.nama_kelas', 'like', $keyword)
                    ->orWhere('jurusan.nama_jurusan', 'like', $keyword);

                if ($hasGuruTabel && Schema::hasColumn('anggota_kelas', 'id_guru')) {
                    $q->orWhere('g_ak.nama_guru', 'like', $keyword);
                }
                if ($hasGuruTabel && $hasKelasGuru) {
                    $q->orWhere('g_kelas.nama_guru', 'like', $keyword);
                }
            });
        }

        $rows = $query->get()->map(function ($row) use ($hasKelasJurusan) {
            $row->id_jurusan = $hasKelasJurusan
                ? ($row->id_jurusan ?? $row->relasi_id_jurusan)
                : $row->relasi_id_jurusan;
            $row->jumlah_siswa = (int) $row->jumlah_siswa;
            $row->nama_wali_kelas = $row->nama_guru ?: '-';

            return $row;
        });

        return match ($filters['urutan']) {
            'jumlah_siswa' => $rows->sortBy([['jumlah_siswa', 'desc'], ['nama_kelas', 'asc']])->values(),
            'jurusan'      => $rows->sortBy([['nama_jurusan', 'asc'], ['nama_kelas', 'asc']])->values(),
            default        => $rows->sortBy('nama_kelas', SORT_NATURAL)->values(),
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

    private function guruList(array $ctx): Collection
    {
        if (! Schema::hasTable('guru')) {
            return collect();
        }

        return DB::table('guru')
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->orderBy('nama_guru')
            ->get(['id_guru', 'nama_guru', 'id_sekolah']);
    }

    public function index(Request $request)
    {
        $ctx     = $this->authContext();
        $filters = $this->validatedFilters($request);

        $semuaKelas = $this->daftarKelas($filters, $ctx);

        $ringkasan = [
            'kelas'      => $semuaKelas->count(),
            'siswa'      => $semuaKelas->sum('jumlah_siswa'),
            'wali_kelas' => $semuaKelas->filter(fn ($k) => ! empty($k->nama_guru))->count(),
        ];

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
            'jurusanList'  => $this->jurusanList($ctx),
            'guruList'     => $this->guruList($ctx),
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

        $guruExistsRule = Rule::exists('guru', 'id_guru');
        if ($idSekolah > 0) {
            $guruExistsRule = $guruExistsRule->where('id_sekolah', $idSekolah);
        }

        $validated = $request->validate([
            'id_jurusan'    => ['required', $jurusanExistsRule],
            'id_guru'       => ['nullable', $guruExistsRule],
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
            'id_guru.exists'      => 'Wali kelas tidak ditemukan untuk sekolah ini.',
            'nama_kelas.unique'   => 'Nama kelas ini sudah terdaftar di sekolah Anda.',
        ]);

        if ($idSekolah <= 0) {
            return back()
                ->withErrors(['nama_kelas' => 'Akun Anda belum terhubung dengan sekolah mana pun.'])
                ->withInput();
        }

        $jurusan = DB::table('jurusan')
            ->where('id_jurusan', $validated['id_jurusan'])
            ->where('id_sekolah', $idSekolah)
            ->first();

        abort_if(! $jurusan, 404);

        $singkatan = $this->ekstrakSingkatanJurusan($jurusan);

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

        $idGuru = ! empty($validated['id_guru']) ? (int) $validated['id_guru'] : null;

        $insertData = [
            'nama_kelas'    => $namaKelas,
            'tingkat_kelas' => $validated['tingkat_kelas'],
            'angkatan'      => $validated['angkatan'] ?? null,
            'id_sekolah'    => $idSekolah,
        ];

        if (Schema::hasColumn('kelas', 'id_jurusan')) {
            $insertData['id_jurusan'] = (int) $jurusan->id_jurusan;
        }

        if (Schema::hasColumn('kelas', 'rombel')) {
            $insertData['rombel'] = trim((string) ($validated['rombel'] ?? '')) ?: null;
        }

        if (Schema::hasColumn('kelas', 'id_guru')) {
            $insertData['id_guru'] = $idGuru;
        }

        DB::table('kelas')->insert($insertData);

        return redirect()
            ->route('admin.kelas', ['tingkat' => $validated['tingkat_kelas']])
            ->with('success', "Kelas {$namaKelas} berhasil dibuat dengan jurusan {$jurusan->nama_jurusan}.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->authContext();

        $kelas = DB::table('kelas')
            ->where('id_kelas', $id)
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->first();

        abort_if(! $kelas, 404);

        $idSekolah = $ctx['isSuperAdmin'] && $request->filled('id_sekolah')
            ? (int) $request->input('id_sekolah')
            : (int) $kelas->id_sekolah;

        $jurusanExistsRule = Rule::exists('jurusan', 'id_jurusan');
        if ($idSekolah > 0) {
            $jurusanExistsRule = $jurusanExistsRule->where('id_sekolah', $idSekolah);
        }

        $guruExistsRule = Rule::exists('guru', 'id_guru');
        if ($idSekolah > 0) {
            $guruExistsRule = $guruExistsRule->where('id_sekolah', $idSekolah);
        }

        $validated = $request->validate([
            'id_jurusan'    => ['required', $jurusanExistsRule],
            'id_guru'       => ['nullable', $guruExistsRule],
            'tingkat_kelas' => ['required', Rule::in(self::TINGKAT)],
            'rombel'        => ['nullable', 'string', 'max:20'],
            'nama_kelas'    => [
                'nullable', 'string', 'max:50',
                Rule::unique('kelas', 'nama_kelas')
                    ->where('id_sekolah', $idSekolah)
                    ->ignore($id, 'id_kelas'),
            ],
            'angkatan'      => ['nullable', 'string', 'max:10'],
            'id_sekolah'    => [Rule::requiredIf($ctx['isSuperAdmin']), 'nullable', 'exists:sekolah,id_sekolah'],
        ], [
            'id_jurusan.required' => 'Jurusan wajib dipilih.',
            'id_jurusan.exists'   => 'Jurusan tidak ditemukan untuk sekolah ini.',
            'id_guru.exists'      => 'Wali kelas tidak ditemukan untuk sekolah ini.',
            'nama_kelas.unique'   => 'Nama kelas ini sudah terdaftar di sekolah ini.',
        ]);

        $jurusan = DB::table('jurusan')
            ->where('id_jurusan', $validated['id_jurusan'])
            ->where('id_sekolah', $idSekolah)
            ->first();

        abort_if(! $jurusan, 404);

        $singkatan = $this->ekstrakSingkatanJurusan($jurusan);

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
            ->where('id_kelas', '<>', $id)
            ->exists();

        if ($duplikatNama) {
            return back()
                ->withErrors(['nama_kelas' => "Nama kelas '{$namaKelas}' sudah terdaftar di sekolah ini."])
                ->withInput(array_merge($request->all(), [
                    '_form'    => 'edit_kelas',
                    'id_kelas' => $id,
                ]));
        }

        $idGuru = ! empty($validated['id_guru']) ? (int) $validated['id_guru'] : null;

        $updateData = [
            'id_sekolah'    => $idSekolah,
            'nama_kelas'    => $namaKelas,
            'tingkat_kelas' => $validated['tingkat_kelas'],
            'angkatan'      => $validated['angkatan'] ?? null,
        ];

        if (Schema::hasColumn('kelas', 'id_jurusan')) {
            $updateData['id_jurusan'] = (int) $jurusan->id_jurusan;
        }

        if (Schema::hasColumn('kelas', 'rombel')) {
            $updateData['rombel'] = trim((string) ($validated['rombel'] ?? '')) ?: null;
        }

        if (Schema::hasColumn('kelas', 'id_guru')) {
            $updateData['id_guru'] = $idGuru;
        }

        DB::transaction(function () use ($id, $kelas, $idSekolah, $updateData, $jurusan, $idGuru) {
            DB::table('kelas')
                ->where('id_kelas', $id)
                ->update($updateData);

            $anggotaUpdate = ['id_sekolah' => $idSekolah];
            if (Schema::hasColumn('anggota_kelas', 'id_jurusan')) {
                $anggotaUpdate['id_jurusan'] = (int) $jurusan->id_jurusan;
            }
            if (Schema::hasColumn('anggota_kelas', 'id_guru')) {
                $anggotaUpdate['id_guru'] = $idGuru;
            }

            DB::table('anggota_kelas')
                ->where('id_kelas', $id)
                ->where('id_sekolah', $kelas->id_sekolah)
                ->update($anggotaUpdate);
        });

        return redirect()
            ->route('admin.kelas', ['tingkat' => $validated['tingkat_kelas']])
            ->with('success', "Kelas {$namaKelas} berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $ctx = $this->authContext();

        $kelas = DB::table('kelas')
            ->where('id_kelas', $id)
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->first();

        abort_if(! $kelas, 404);

        $namaKelas = $kelas->nama_kelas;
        $tingkat   = $kelas->tingkat_kelas;

        DB::transaction(function () use ($id, $kelas) {
            $anggotaIds = DB::table('anggota_kelas')
                ->where('id_kelas', $id)
                ->where('id_sekolah', $kelas->id_sekolah)
                ->pluck('id_anggota_kelas');

            if ($anggotaIds->isNotEmpty()) {
                if (Schema::hasTable('absensi')) {
                    DB::table('absensi')->whereIn('id_anggota_kelas', $anggotaIds)->delete();
                }
                if (Schema::hasTable('izin')) {
                    DB::table('izin')->whereIn('id_anggota_kelas', $anggotaIds)->delete();
                }
                DB::table('anggota_kelas')
                    ->whereIn('id_anggota_kelas', $anggotaIds)
                    ->delete();
            }

            DB::table('kelas')
                ->where('id_kelas', $id)
                ->where('id_sekolah', $kelas->id_sekolah)
                ->delete();
        });

        return redirect()
            ->route('admin.kelas', array_filter(['tingkat' => $tingkat]))
            ->with('success', "Kelas {$namaKelas} berhasil dihapus.");
    }

    public function show(Request $request, int $id)
    {
        $ctx = $this->authContext();
        $hasKelasJurusan = Schema::hasColumn('kelas', 'id_jurusan');
        $hasKelasGuru = Schema::hasColumn('kelas', 'id_guru');

        $kelasQuery = DB::table('kelas')
            ->when($hasKelasJurusan, function ($q) {
                $q->leftJoin('jurusan', 'jurusan.id_jurusan', '=', 'kelas.id_jurusan')
                    ->addSelect('jurusan.nama_jurusan', 'jurusan.singkatan');
            })
            ->when($hasKelasGuru, function ($q) {
                $q->leftJoin('guru as gk', 'gk.id_guru', '=', 'kelas.id_guru')
                    ->addSelect('gk.nama_guru as wali_kelas_kelas');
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

        $waliKelas = ($kelas->wali_kelas_kelas ?? null)
            ?? $siswa->pluck('nama_guru')->filter()->first();

        return view('admin.kelas.show', [
            'kelas'      => $kelas,
            'siswa'      => $siswa,
            'calonSiswa' => $calonSiswa,
            'jurusan'    => $namaJurusanKelas,
            'waliKelas'  => $waliKelas,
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

        $validSiswaIds = DB::table('siswa')
            ->where('id_sekolah', $idSekolah)
            ->whereIn('id_siswa', $requestedIds)
            ->pluck('id_siswa');

        if ($validSiswaIds->isEmpty()) {
            return back()->withErrors(['siswa_ids' => 'Tidak ada siswa valid dari sekolah ini yang dipilih.']);
        }

        $existingIds = DB::table('anggota_kelas')
            ->where('id_kelas', $kelas->id_kelas)
            ->where('id_sekolah', $idSekolah)
            ->whereIn('id_siswa', $validSiswaIds)
            ->pluck('id_siswa')
            ->flip();

        $idJurusan = Schema::hasColumn('kelas', 'id_jurusan') ? ($kelas->id_jurusan ?? null) : null;
        $idGuru = Schema::hasColumn('kelas', 'id_guru') ? ($kelas->id_guru ?? null) : null;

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
                'id_guru'    => $idGuru,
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
        $filters = $this->validatedFilters($request);
        $rows    = $this->daftarKelas($filters, $ctx);

        $namaFile = 'daftar-kelas-' . now()->toDateString() . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'No', 'Nama Kelas', 'Tingkat', 'Jurusan', 'Wali Kelas', 'Angkatan', 'Jumlah Siswa',
            ], ';');

            foreach ($rows as $i => $row) {
                fputcsv($out, [
                    $i + 1,
                    $row->nama_kelas,
                    $row->tingkat_kelas,
                    $row->nama_jurusan ?? '-',
                    $row->nama_wali_kelas,
                    $row->angkatan ?? '-',
                    $row->jumlah_siswa,
                ], ';');
            }

            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}