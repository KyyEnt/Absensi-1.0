<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    // Kunci pengaturan umum beserta nilai bawaannya (dipakai bila belum tersimpan di tabel `pengaturan`).
    private const BAWAAN_UMUM = [
        'telepon' => null,
        'email_kontak' => null,
        'alamat' => null,
        'email_notifikasi' => 'no-reply@sekolah.com',
    ];

    public function index(): View
    {
        $disk = Storage::disk('local');

        $daftarBackup = collect($disk->files(BackupController::FOLDER))
            ->filter(fn (string $path) => preg_match(BackupController::POLA_NAMA_FILE, basename($path)) === 1)
            ->map(fn (string $path) => [
                'nama' => basename($path),
                'ukuran' => $disk->size($path),
                'dibuat' => Carbon::createFromTimestamp($disk->lastModified($path)),
            ])
            ->sortByDesc(fn (array $backup) => $backup['dibuat']->getTimestamp())
            ->values();

        $pengaturanUmum = Pengaturan::ambilBanyak(self::BAWAAN_UMUM);

        return view('superadmin.pengaturan.index', compact('daftarBackup', 'pengaturanUmum'));
    }

    public function updateUmum(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'telepon' => ['nullable', 'string', 'regex:/^[0-9+\-\s()]{6,20}$/'],
            'email_kontak' => ['nullable', 'string', 'email', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'email_notifikasi' => ['required', 'string', 'email', 'max:255'],
        ], [
            'telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung (6–20 karakter).',
            'email_kontak.email' => 'Format email kontak tidak valid.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'email_notifikasi.required' => 'Email notifikasi wajib diisi.',
            'email_notifikasi.email' => 'Format email notifikasi tidak valid.',
        ]);

        foreach ($validated as $kunci => $nilai) {
            Pengaturan::simpan($kunci, $nilai);
        }

        return redirect()
            ->route('superadmin.pengaturan')
            ->with('success', 'Pengaturan umum berhasil disimpan.');
    }

    public function updateProfil(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$request->user()->id],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
        ]);

        $request->user()->update($validated);

        return redirect()
            ->route('superadmin.pengaturan')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password_lama.current_password' => 'Password lama tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        // Cast 'password' => 'hashed' pada model User otomatis meng-hash nilainya.
        $request->user()->update(['password' => $validated['password']]);

        return redirect()
            ->route('superadmin.pengaturan')
            ->with('success', 'Password berhasil diganti.');
    }
}
