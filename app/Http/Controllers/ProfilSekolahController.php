<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Sekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfilSekolahController extends Controller
{
    private function resolveSekolah(): ?Sekolah
    {
        $user = Auth::user();

        if (!$user) {
            return null;
        }

        $admin = Admin::where('username', $user->email)
            ->orWhere('nama_admin', $user->name)
            ->first();

        if ($admin && $admin->id_sekolah) {
            return Sekolah::where('id_sekolah', $admin->id_sekolah)->first();
        }

        return Sekolah::first();
    }

    public function index(): View
    {
        $sekolah = $this->resolveSekolah();
        $idSekolah = $sekolah?->id_sekolah;

        $stats = [
            'total_siswa'   => $idSekolah ? DB::table('siswa')->where('id_sekolah', $idSekolah)->count() : DB::table('siswa')->count(),
            'total_kelas'   => $idSekolah ? DB::table('kelas')->where('id_sekolah', $idSekolah)->count() : DB::table('kelas')->count(),
            'total_jurusan' => $idSekolah ? DB::table('jurusan')->where('id_sekolah', $idSekolah)->count() : DB::table('jurusan')->count(),
            'total_guru'    => $idSekolah ? DB::table('guru')->where('id_sekolah', $idSekolah)->count() : DB::table('guru')->count(),
            'kartu_aktif'   => $idSekolah
                ? DB::table('kartu_rfid')->where('id_sekolah', $idSekolah)->where('status_kartu', 'aktif')->count()
                : DB::table('kartu_rfid')->where('status_kartu', 'aktif')->count(),
        ];

        return view('admin.profil-sekolah', compact('sekolah', 'stats'));
    }

    public function update(Request $request): RedirectResponse
    {
        $sekolah = $this->resolveSekolah();

        $validated = $request->validate([
            'nama_sekolah'   => ['required', 'string', 'max:150'],
            'npsn'           => ['required', 'string', 'max:20', 'unique:sekolah,npsn,' . ($sekolah->id_sekolah ?? 'NULL') . ',id_sekolah'],
            'alamat_sekolah' => ['nullable', 'string'],
        ]);

        if ($sekolah) {
            $sekolah->update($validated);
        } else {
            Sekolah::create($validated);
        }

        return redirect()
            ->route('admin.profil-sekolah')
            ->with('success', 'Profil sekolah berhasil diperbarui.');
    }
}