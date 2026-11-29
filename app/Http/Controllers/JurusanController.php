<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JurusanController extends Controller
{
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

        DB::table('jurusan')->insert([
            'nama_jurusan' => trim($validated['nama_jurusan']),
            'id_sekolah'   => $idSekolah,
        ]);

        return redirect()
            ->route('admin.kelas')
            ->with('success', "Jurusan {$validated['nama_jurusan']} berhasil ditambahkan.");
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
        ], [
            'nama_jurusan.required' => 'Nama jurusan wajib diisi.',
            'nama_jurusan.max'      => 'Nama jurusan maksimal 100 karakter.',
            'nama_jurusan.unique'   => 'Nama jurusan ini sudah digunakan di sekolah tersebut.',
        ]);

        DB::table('jurusan')
            ->where('id_jurusan', $jurusan->id_jurusan)
            ->update([
                'nama_jurusan' => trim($validated['nama_jurusan']),
            ]);

        return redirect()
            ->route('admin.kelas')
            ->with('success', "Jurusan berhasil diperbarui menjadi {$validated['nama_jurusan']}.");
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

        $dipakai = DB::table('anggota_kelas')
            ->where('id_jurusan', $jurusan->id_jurusan)
            ->exists();

        if ($dipakai) {
            return redirect()
                ->route('admin.kelas')
                ->withErrors(['nama_jurusan' => 'Jurusan tidak dapat dihapus karena sudah dipakai pada anggota kelas.']);
        }

        DB::table('jurusan')->where('id_jurusan', $jurusan->id_jurusan)->delete();

        return redirect()
            ->route('admin.kelas')
            ->with('success', "Jurusan {$jurusan->nama_jurusan} berhasil dihapus.");
    }
}