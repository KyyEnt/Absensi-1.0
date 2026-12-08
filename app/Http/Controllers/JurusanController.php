<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class JurusanController extends Controller
{
    /**
     * Membuat singkatan otomatis dari nama jurusan dengan mengabaikan kata penghubung.
     * Jika singkatan manual diisi, nilai tersebut yang digunakan.
     */
    private function generateSingkatan(string $namaJurusan, ?string $customSingkatan = null): string
    {
        if (! empty(trim((string) $customSingkatan))) {
            return mb_strtoupper(trim((string) $customSingkatan));
        }

        $bagianUtama = explode('/', $namaJurusan)[0];

        $kataPenghubung = [
            'dan', 'atau', 'serta', 'di', 'ke', 'dari',
            'yang', 'untuk', 'dengan', 'pada', 'dalam',
            'of', 'and', 'the', 'in',
        ];

        $kataList = preg_split('/\s+/u', trim($bagianUtama)) ?: [];
        $singkatan = '';

        foreach ($kataList as $kata) {
            $bersih = preg_replace('/[^a-zA-Z0-9]/u', '', $kata);
            if ($bersih === '') {
                continue;
            }

            if (in_array(mb_strtolower($bersih), $kataPenghubung, true)) {
                continue;
            }

            $singkatan .= mb_strtoupper(mb_substr($bersih, 0, 1));
        }

        if ($singkatan !== '') {
            return $singkatan;
        }

        $fallback = preg_replace('/[^a-zA-Z0-9]/u', '', $bagianUtama);

        return mb_strtoupper(mb_substr($fallback, 0, 4));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isSuperAdmin = in_array($user?->role, ['super_admin', 'superadmin'], true);

        $idSekolah = $isSuperAdmin
            ? (int) ($request->input('id_sekolah') ?: ($user?->id_sekolah ?? 0))
            : (int) ($user?->id_sekolah ?? 0);

        $validated = $request->validate([
            'nama_jurusan' => [
                'required',
                'string',
                'max:100',
                Rule::unique('jurusan', 'nama_jurusan')->where('id_sekolah', $idSekolah),
            ],
            'singkatan' => ['nullable', 'string', 'max:20'],
            'id_sekolah' => [
                Rule::requiredIf($isSuperAdmin && $idSekolah <= 0),
                'nullable',
                'exists:sekolah,id_sekolah',
            ],
        ], [
            'nama_jurusan.required' => 'Nama jurusan wajib diisi.',
            'nama_jurusan.max'      => 'Nama jurusan maksimal 100 karakter.',
            'nama_jurusan.unique'   => 'Jurusan ini sudah terdaftar di sekolah tersebut.',
        ]);

        if ($idSekolah <= 0) {
            return redirect()
                ->route('admin.kelas')
                ->withErrors(['nama_jurusan' => 'Akun belum terhubung dengan data sekolah.'])
                ->withInput();
        }

        $namaJurusan = trim($validated['nama_jurusan']);
        $singkatan   = $this->generateSingkatan($namaJurusan, $validated['singkatan'] ?? null);

        $data = [
            'nama_jurusan' => $namaJurusan,
            'id_sekolah'   => $idSekolah,
        ];

        if (Schema::hasColumn('jurusan', 'singkatan')) {
            $data['singkatan'] = $singkatan;
        }

        DB::table('jurusan')->insert($data);

        return redirect()
            ->route('admin.kelas')
            ->with('success', "Jurusan {$namaJurusan} ({$singkatan}) berhasil ditambahkan.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        $isSuperAdmin = in_array($user?->role, ['super_admin', 'superadmin'], true);
        $idSekolah = (int) ($user?->id_sekolah ?? 0);

        $jurusan = DB::table('jurusan')
            ->where('id_jurusan', $id)
            ->when(! $isSuperAdmin && $idSekolah > 0, fn ($q) => $q->where('id_sekolah', $idSekolah))
            ->first();

        abort_if(! $jurusan, 404);

        $validated = $request->validate([
            'nama_jurusan' => [
                'required',
                'string',
                'max:100',
                Rule::unique('jurusan', 'nama_jurusan')
                    ->where('id_sekolah', $jurusan->id_sekolah)
                    ->ignore($jurusan->id_jurusan, 'id_jurusan'),
            ],
            'singkatan' => ['nullable', 'string', 'max:20'],
        ], [
            'nama_jurusan.required' => 'Nama jurusan wajib diisi.',
            'nama_jurusan.max'      => 'Nama jurusan maksimal 100 karakter.',
            'nama_jurusan.unique'   => 'Nama jurusan ini sudah digunakan di sekolah tersebut.',
        ]);

        $namaJurusan = trim($validated['nama_jurusan']);
        $singkatan   = $this->generateSingkatan($namaJurusan, $validated['singkatan'] ?? null);

        $data = [
            'nama_jurusan' => $namaJurusan,
        ];

        if (Schema::hasColumn('jurusan', 'singkatan')) {
            $data['singkatan'] = $singkatan;
        }

        DB::table('jurusan')
            ->where('id_jurusan', $jurusan->id_jurusan)
            ->update($data);

        return redirect()
            ->route('admin.kelas')
            ->with('success', "Jurusan berhasil diperbarui menjadi {$namaJurusan} ({$singkatan}).");
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = Auth::user();
        $isSuperAdmin = in_array($user?->role, ['super_admin', 'superadmin'], true);
        $idSekolah = (int) ($user?->id_sekolah ?? 0);

        $jurusan = DB::table('jurusan')
            ->where('id_jurusan', $id)
            ->when(! $isSuperAdmin && $idSekolah > 0, fn ($q) => $q->where('id_sekolah', $idSekolah))
            ->first();

        abort_if(! $jurusan, 404);

        $dipakaiDiKelas = Schema::hasColumn('kelas', 'id_jurusan')
            && DB::table('kelas')->where('id_jurusan', $jurusan->id_jurusan)->exists();

        $dipakaiDiAnggota = DB::table('anggota_kelas')
            ->where('id_jurusan', $jurusan->id_jurusan)
            ->exists();

        if ($dipakaiDiKelas || $dipakaiDiAnggota) {
            return redirect()
                ->route('admin.kelas')
                ->withErrors(['nama_jurusan' => 'Jurusan tidak dapat dihapus karena sudah dipakai pada kelas atau anggota kelas.']);
        }

        DB::table('jurusan')->where('id_jurusan', $jurusan->id_jurusan)->delete();

        return redirect()
            ->route('admin.kelas')
            ->with('success', "Jurusan {$jurusan->nama_jurusan} berhasil dihapus.");
    }
}