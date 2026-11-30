<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Sekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminSekolahController extends Controller
{
    public function index(): View
    {
        $adminSekolah = User::query()
            ->leftJoin('sekolah', 'users.id_sekolah', '=', 'sekolah.id_sekolah')
            ->where('users.role', Role::Admin->value)
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.id_sekolah',
                'users.role',
                'users.created_at',
                'sekolah.nama_sekolah'
            )
            ->orderByDesc('users.id')
            ->get();

        return view('superadmin.admin-sekolah.index', compact('adminSekolah'));
    }

    public function create()
    {
        return view('superadmin.admin-sekolah.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_sekolah' => ['required', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            'nama_sekolah.max' => 'Nama sekolah maksimal 150 karakter.',
            'name.required' => 'Nama admin wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        DB::transaction(function () use ($validated) {
            $sekolahId = DB::table('sekolah')->insertGetId([
                'nama_sekolah' => $validated['nama_sekolah'],
                'logo' => '',
                'npsn' => 'P' . now()->format('ymdHis') . random_int(1000, 9999),
                'alamat_sekolah' => null,
            ]);

            $user = new User([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'], // otomatis di-hash oleh cast 'password' => 'hashed'
                'id_sekolah' => (int) $sekolahId,
            ]);
            $user->role = Role::Admin;
            $user->save();
        });

        return redirect()
            ->route('superadmin.admin-sekolah')
            ->with('success', 'Nama sekolah dan akun admin sekolah berhasil dibuat.');
    }
    public function show($id)
    {
        $admin = User::with('sekolah')->where('role', 'admin')->findOrFail($id);

        return view('superadmin.admin-sekolah.show', compact('admin'));
    }

    public function destroy($id)
    {
        $admin = User::where('role', 'admin')->findOrFail($id);

        $idSekolah = $admin->id_sekolah;
        $admin->delete();

        // Opsional: hapus sekolah jika sudah tidak punya admin sama sekali
        if ($idSekolah && ! User::where('id_sekolah', $idSekolah)->exists()) {
            Sekolah::where('id_sekolah', $idSekolah)->delete();
        }

        return redirect()->route('superadmin.admin-sekolah')
            ->with('success', 'Akun admin sekolah berhasil dihapus.');
    }
    public function edit($id)
    {
        $admin = User::with('sekolah')->where('role', 'admin')->findOrFail($id);

        return view('superadmin.admin-sekolah.edit', compact('admin'));
    }

    public function update(Request $request, $id)
    {
        $admin = User::where('role', 'admin')->findOrFail($id);

        $validated = $request->validate([
            'nama_sekolah'   => ['required', 'string', 'max:150'],
            'npsn'           => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('sekolah', 'npsn')->ignore($admin->id_sekolah, 'id_sekolah')
            ],
            'alamat_sekolah' => ['nullable', 'string'],
            'name'           => ['required', 'string', 'max:255'],
            'email'          => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($admin->id)
            ],
            'password'       => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        // Data sekolah (buat baru jika akun ini belum punya sekolah)
        $dataSekolah = [
            'nama_sekolah'   => $validated['nama_sekolah'],
            'npsn'           => $validated['npsn'] ?? null,
            'alamat_sekolah' => $validated['alamat_sekolah'] ?? null,
        ];

        if ($admin->id_sekolah) {
            Sekolah::where('id_sekolah', $admin->id_sekolah)->update($dataSekolah);
        } else {
            $sekolah = Sekolah::create($dataSekolah);
            $admin->id_sekolah = $sekolah->id_sekolah;
        }

        // Data akun
        $admin->name  = $validated['name'];
        $admin->email = $validated['email'];

        if (! empty($validated['password'])) {
            $admin->password = Hash::make($validated['password']);
        }

        $admin->save();

        return redirect()
            ->route('superadmin.admin-sekolah')
            ->with('success', 'Data admin sekolah berhasil diperbarui.');
    }
}
