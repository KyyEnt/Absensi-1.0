<?php

namespace App\Http\Controllers;

use App\Models\PesanPendaftaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Email atau password salah.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        return redirect()->route($user->dashboardRoute());
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                'unique:users,email',
                Rule::unique('pesan_pendaftaran', 'email')->where('status', 'pending'),
            ],
            'nama_sekolah' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:20', 'unique:sekolah,npsn'],
            'no_telp' => ['nullable', 'string', 'max:20'],
            'alamat_sekolah' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.unique' => 'Email sudah terdaftar atau sedang menunggu verifikasi Super Admin.',
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            'npsn.unique' => 'NPSN sudah terdaftar pada sistem.',
        ]);

        PesanPendaftaran::create([
            'nama_lengkap' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'nama_sekolah' => $data['nama_sekolah'],
            'npsn' => $data['npsn'] ?? null,
            'no_telp' => $data['no_telp'] ?? null,
            'alamat_sekolah' => $data['alamat_sekolah'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('login')
            ->with('status', 'Pendaftaran terkirim ke inbox Super Admin. Akun Anda akan aktif setelah disetujui.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }
}