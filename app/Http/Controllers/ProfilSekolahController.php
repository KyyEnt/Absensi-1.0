<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Sekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfilSekolahController extends Controller
{
    private function resolveSekolah(): ?Sekolah
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        $isSuperAdmin = in_array($user->role ?? null, ['super_admin', 'superadmin'], true);

        // Untuk admin sekolah: wajib terikat ke id_sekolah miliknya (tidak fallback ke sekolah lain)
        if (! $isSuperAdmin) {
            $idSekolah = (int) ($user->id_sekolah ?? 0);
            if ($idSekolah <= 0) {
                return null;
            }

            return Sekolah::where('id_sekolah', $idSekolah)->first();
        }

        // Untuk super_admin: cek tabel admin jika ada, lalu sekolah pertama sebagai pratinjau
        $admin = Admin::where('username', $user->email)
            ->orWhere('username', $user->name)
            ->orWhere('nama_admin', $user->name)
            ->first();

        if ($admin && ! empty($admin->id_sekolah)) {
            $sekolah = Sekolah::where('id_sekolah', (int) $admin->id_sekolah)->first();
            if ($sekolah) {
                return $sekolah;
            }
        }

        return Sekolah::orderBy('id_sekolah')->first();
    }

    public function index(): View
    {
        $user = Auth::user();
        $isSuperAdmin = in_array($user?->role ?? null, ['super_admin', 'superadmin'], true);
        $sekolah = $this->resolveSekolah();
        $idSekolah = $sekolah?->id_sekolah;

        if (! $isSuperAdmin && ! $idSekolah) {
            $stats = [
                'total_siswa'   => 0,
                'total_kelas'   => 0,
                'total_jurusan' => 0,
                'total_guru'    => 0,
                'kartu_aktif'   => 0,
            ];

            return view('admin.profil-sekolah', compact('sekolah', 'stats'));
        }

        $stats = [
            'total_siswa'   => $idSekolah
                ? DB::table('siswa')->where('id_sekolah', $idSekolah)->count()
                : DB::table('siswa')->count(),
            'total_kelas'   => $idSekolah
                ? DB::table('kelas')->where('id_sekolah', $idSekolah)->count()
                : DB::table('kelas')->count(),
            'total_jurusan' => $idSekolah
                ? DB::table('jurusan')->where('id_sekolah', $idSekolah)->count()
                : DB::table('jurusan')->count(),
            'total_guru'    => $idSekolah
                ? DB::table('guru')->where('id_sekolah', $idSekolah)->count()
                : DB::table('guru')->count(),
            'kartu_aktif'   => $idSekolah
                ? DB::table('kartu_rfid')->where('id_sekolah', $idSekolah)->where('status_kartu', 'aktif')->count()
                : DB::table('kartu_rfid')->where('status_kartu', 'aktif')->count(),
        ];

        return view('admin.profil-sekolah', compact('sekolah', 'stats'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isSuperAdmin = in_array($user?->role ?? null, ['super_admin', 'superadmin'], true);
        $sekolah = $this->resolveSekolah();

        if (! $isSuperAdmin && ! $sekolah) {
            return redirect()
                ->route('admin.profil-sekolah')
                ->withErrors(['nama_sekolah' => 'Akun Anda belum terhubung dengan data sekolah mana pun.']);
        }

        $validated = $request->validate([
            'nama_sekolah'   => ['required', 'string', 'max:150'],
            'npsn'           => ['required', 'string', 'max:20', 'unique:sekolah,npsn,' . ($sekolah->id_sekolah ?? 'NULL') . ',id_sekolah'],
            'alamat_sekolah' => ['nullable', 'string'],
            'logo'           => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ]);

        $dataToSave = [
            'nama_sekolah'   => $validated['nama_sekolah'],
            'npsn'           => $validated['npsn'],
            'alamat_sekolah' => $validated['alamat_sekolah'] ?? null,
        ];

        if ($request->hasFile('logo')) {
            $oldLogo = $sekolah?->logo;
            if (! empty($oldLogo) && ! Str::startsWith($oldLogo, ['http://', 'https://', '/']) && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }

            $dataToSave['logo'] = $request->file('logo')->store('logos', 'public');
        } elseif (! $sekolah) {
            // Kolom `logo` pada tabel `sekolah` bertipe NOT NULL, jadi diberi string kosong jika belum ada file
            $dataToSave['logo'] = '';
        }

        if ($sekolah) {
            $sekolah->update($dataToSave);
        } else {
            Sekolah::create($dataToSave);
        }

        return redirect()
            ->route('admin.profil-sekolah')
            ->with('success', 'Profil sekolah berhasil diperbarui.');
    }
}