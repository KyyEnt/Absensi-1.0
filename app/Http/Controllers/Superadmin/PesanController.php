<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\Paket;
use App\Models\PesanPendaftaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PesanController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $query = PesanPendaftaran::query()->latest();

        if (in_array($status, ['pending', 'disetujui', 'ditolak'], true)) {
            $query->where('status', $status);
        }

        $pesanList = $query->paginate(15)->withQueryString();

        $jumlahPending = PesanPendaftaran::where('status', 'pending')->count();

        return view('superadmin.pesan.index', compact('pesanList', 'status', 'jumlahPending'));
    }

    public function setujui(int $id): RedirectResponse
    {
        $pesan = PesanPendaftaran::findOrFail($id);

        if ($pesan->status !== 'pending') {
            return back()->with('error', 'Pesan pendaftaran ini sudah diproses sebelumnya.');
        }

        if (User::where('email', $pesan->email)->exists()) {
            return back()->with('error', 'Email pendaftar sudah digunakan pada akun aktif.');
        }

        DB::transaction(function () use ($pesan) {
            $idSekolah = DB::table('sekolah')->insertGetId([
                'nama_sekolah' => $pesan->nama_sekolah,
                'logo' => null,
                'npsn' => $pesan->npsn,
                'alamat_sekolah' => $pesan->alamat_sekolah,
            ]);

            $user = new User([
                'name' => $pesan->nama_lengkap,
                'email' => $pesan->email,
                'password' => $pesan->getRawOriginal('password'),
                'id_sekolah' => $idSekolah,
            ]);
            // Password di pesan_pendaftaran sudah di-hash oleh cast 'hashed'.
            // Jika menggunakan Laravel hashed cast, set hash langsung via forceFill:
            $user->forceFill([
                'password' => $pesan->getAttributes()['password'],
                'id_sekolah' => $idSekolah,
            ]);
            $user->role = Role::Admin;
            $user->save();

            $paketFree = Paket::whereRaw('LOWER(nama_paket) = ?', ['free'])->first();
            if ($paketFree) {
                $mulai = now()->toDateString();
                $berakhir = $paketFree->periode === 'tahunan'
                    ? now()->addYear()->toDateString()
                    : now()->addMonth()->toDateString();

                Langganan::create([
                    'id_sekolah' => $idSekolah,
                    'id_paket' => $paketFree->id_paket,
                    'tanggal_mulai' => $mulai,
                    'tanggal_berakhir' => $berakhir,
                    'status' => 'aktif',
                ]);
            }

            $pesan->update([
                'status' => 'disetujui',
                'diproses_pada' => now(),
            ]);
        });

        return redirect()
            ->route('superadmin.pesan', ['status' => 'pending'])
            ->with('success', "Pendaftaran {$pesan->nama_sekolah} di-ACC. Akun admin sekolah telah dibuat.");
    }

    public function tolak(int $id): RedirectResponse
    {
        $pesan = PesanPendaftaran::findOrFail($id);

        if ($pesan->status !== 'pending') {
            return back()->with('error', 'Pesan pendaftaran ini sudah diproses sebelumnya.');
        }

        $pesan->update([
            'status' => 'ditolak',
            'diproses_pada' => now(),
        ]);

        return redirect()
            ->route('superadmin.pesan', ['status' => 'pending'])
            ->with('success', "Pendaftaran dari {$pesan->nama_lengkap} telah ditolak.");
    }
}