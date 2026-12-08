<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GuruController extends Controller
{
    /**
     * Mengambil konteks peran dan id_sekolah pengguna yang sedang login.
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
     * Menampilkan daftar guru, form tambah/edit guru, dan form penetapan wali kelas.
     */
    public function index(Request $request): View
    {
        $ctx = $this->authContext();
        $hasSchoolFilter = ! $ctx['isSuperAdmin'];

        $filters = $request->validate([
            'search'        => ['nullable', 'string', 'max:100'],
            'status_guru'   => ['nullable', 'string', 'max:30'],
            'jenis_kelamin' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
        ]);

        // Ambil daftar guru beserta kelas binaan langsung dari tabel kelas
        $query = DB::table('guru as g')
            ->leftJoin('sekolah as s', 'g.id_sekolah', '=', 's.id_sekolah')
            ->leftJoin('kelas as k', 'g.id_guru', '=', 'k.id_guru')
            ->when($hasSchoolFilter, fn ($q) => $q->where('g.id_sekolah', $ctx['idSekolah']))
            ->select(
                'g.id_guru',
                'g.nip',
                'g.nama_guru',
                'g.no_telp',
                'g.email',
                'g.status_guru',
                'g.jenis_kelamin',
                'g.id_sekolah',
                's.nama_sekolah',
                DB::raw("GROUP_CONCAT(DISTINCT k.nama_kelas ORDER BY k.nama_kelas SEPARATOR ', ') as kelas_binaan")
            )
            ->groupBy(
                'g.id_guru',
                'g.nip',
                'g.nama_guru',
                'g.no_telp',
                'g.email',
                'g.status_guru',
                'g.jenis_kelamin',
                'g.id_sekolah',
                's.nama_sekolah'
            );

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('g.nama_guru', 'like', "%{$search}%")
                    ->orWhere('g.nip', 'like', "%{$search}%")
                    ->orWhere('g.email', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['status_guru'])) {
            $query->where('g.status_guru', $filters['status_guru']);
        }

        if (! empty($filters['jenis_kelamin'])) {
            $query->where('g.jenis_kelamin', $filters['jenis_kelamin']);
        }

        $guruList = $query->orderBy('g.nama_guru')->paginate(10)->withQueryString();

        // Daftar guru untuk dropdown penetapan wali kelas
        $semuaGuru = DB::table('guru')
            ->when($hasSchoolFilter, fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->orderBy('nama_guru')
            ->get(['id_guru', 'nama_guru', 'nip', 'id_sekolah']);

        // Daftar kelas beserta wali kelas aktifnya dari kelas.id_guru
        $kelasList = DB::table('kelas as k')
            ->leftJoin('guru as g', 'k.id_guru', '=', 'g.id_guru')
            ->when($hasSchoolFilter, fn ($q) => $q->where('k.id_sekolah', $ctx['idSekolah']))
            ->select(
                'k.id_kelas',
                'k.nama_kelas',
                'k.tingkat_kelas',
                'k.angkatan',
                'k.id_sekolah',
                'g.id_guru as id_wali_kelas',
                'g.nama_guru as nama_wali_kelas'
            )
            ->orderBy('k.nama_kelas')
            ->get();

        $sekolahList = $ctx['isSuperAdmin']
            ? DB::table('sekolah')->orderBy('nama_sekolah')->get()
            : collect();

        return view('admin.guru.index', [
            'guruList'     => $guruList,
            'semuaGuru'    => $semuaGuru,
            'kelasList'    => $kelasList,
            'sekolahList'  => $sekolahList,
            'filters'      => $filters,
            'isSuperAdmin' => $ctx['isSuperAdmin'],
        ]);
    }

    /**
     * Menyimpan data guru baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $ctx = $this->authContext();
        $idSekolah = $ctx['isSuperAdmin'] ? (int) $request->input('id_sekolah') : $ctx['idSekolah'];

        if ($idSekolah <= 0) {
            return back()
                ->withErrors(['id_sekolah' => 'Sekolah belum ditentukan untuk akun ini.'])
                ->withInput();
        }

        $validated = $request->validate([
            'nip'           => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('guru', 'nip')->where('id_sekolah', $idSekolah),
            ],
            'nama_guru'     => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'status_guru'   => ['required', Rule::in(['PNS', 'PPPK', 'Honorer'])],
            'no_telp'       => ['nullable', 'string', 'max:20'],
            'email'         => ['nullable', 'email', 'max:100'],
            'id_sekolah'    => [Rule::requiredIf($ctx['isSuperAdmin']), 'nullable', 'exists:sekolah,id_sekolah'],
        ]);

        Guru::create([
            'nip'           => ! empty($validated['nip']) ? trim($validated['nip']) : null,
            'nama_guru'     => trim($validated['nama_guru']),
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'status_guru'   => $validated['status_guru'],
            'no_telp'       => ! empty($validated['no_telp']) ? trim($validated['no_telp']) : null,
            'email'         => ! empty($validated['email']) ? trim($validated['email']) : null,
            'id_sekolah'    => $idSekolah,
        ]);

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    /**
     * Memperbarui data guru yang sudah ada.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->authContext();

        $guru = Guru::query()
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->where('id_guru', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'nip'           => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('guru', 'nip')
                    ->where('id_sekolah', (int) $guru->id_sekolah)
                    ->ignore($id, 'id_guru'),
            ],
            'nama_guru'     => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'status_guru'   => ['required', Rule::in(['PNS', 'PPPK', 'Honorer'])],
            'no_telp'       => ['nullable', 'string', 'max:20'],
            'email'         => ['nullable', 'email', 'max:100'],
        ]);

        $guru->update([
            'nip'           => ! empty($validated['nip']) ? trim($validated['nip']) : null,
            'nama_guru'     => trim($validated['nama_guru']),
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'status_guru'   => $validated['status_guru'],
            'no_telp'       => ! empty($validated['no_telp']) ? trim($validated['no_telp']) : null,
            'email'         => ! empty($validated['email']) ? trim($validated['email']) : null,
        ]);

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    /**
     * Menghapus data guru.
     */
    public function destroy(int $id): RedirectResponse
    {
        $ctx = $this->authContext();

        $guru = Guru::query()
            ->when(! $ctx['isSuperAdmin'], fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->where('id_guru', $id)
            ->firstOrFail();

        $guru->delete();

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil dihapus.');
    }

    /**
     * Menetapkan wali kelas ke tabel `kelas` dan menyinkronkan `anggota_kelas` bila sudah ada siswa.
     */
    public function assignWaliKelas(Request $request): RedirectResponse
    {
        $ctx = $this->authContext();
        $hasSchoolFilter = ! $ctx['isSuperAdmin'];

        $kelasRule = Rule::exists('kelas', 'id_kelas');
        $guruRule  = Rule::exists('guru', 'id_guru');

        if ($hasSchoolFilter) {
            $kelasRule = $kelasRule->where('id_sekolah', $ctx['idSekolah']);
            $guruRule  = $guruRule->where('id_sekolah', $ctx['idSekolah']);
        }

        $validated = $request->validate([
            'id_kelas' => ['required', 'integer', $kelasRule],
            'id_guru'  => ['nullable', 'integer', $guruRule],
        ]);

        $kelas = DB::table('kelas')
            ->where('id_kelas', $validated['id_kelas'])
            ->when($hasSchoolFilter, fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->first();

        if (! $kelas) {
            return back()
                ->withErrors(['id_kelas' => 'Kelas tidak ditemukan atau di luar sekolah Anda.'])
                ->withInput();
        }

        if (! empty($validated['id_guru'])) {
            $guru = DB::table('guru')
                ->where('id_guru', $validated['id_guru'])
                ->when($hasSchoolFilter, fn ($q) => $q->where('id_sekolah', $ctx['idSekolah']))
                ->first();

            if (! $guru) {
                return back()
                    ->withErrors(['id_guru' => 'Guru tidak ditemukan atau di luar sekolah Anda.'])
                    ->withInput();
            }

            if ((int) $guru->id_sekolah !== (int) $kelas->id_sekolah) {
                return back()
                    ->withErrors(['id_guru' => 'Guru harus berasal dari sekolah yang sama dengan kelas.'])
                    ->withInput();
            }
        }

        $idGuruBaru = $validated['id_guru'] ?? null;

        DB::transaction(function () use ($validated, $idGuruBaru) {
            DB::table('kelas')
                ->where('id_kelas', $validated['id_kelas'])
                ->update(['id_guru' => $idGuruBaru]);

            DB::table('anggota_kelas')
                ->where('id_kelas', $validated['id_kelas'])
                ->update(['id_guru' => $idGuruBaru]);
        });

        return redirect()
            ->route('admin.guru.index')
            ->with('success', "Penugasan wali kelas untuk kelas {$kelas->nama_kelas} berhasil disimpan.");
    }
}