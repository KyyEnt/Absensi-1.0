<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\Paket;
use App\Models\User;
use Illuminate\Http\Request;

class LanggananController extends Controller
{
    public function index(Request $request)
    {
        $langganan = Langganan::with(['sekolah', 'paket'])
            ->when($request->q, fn($q, $s) =>
            $q->whereHas('sekolah', fn($w) => $w->where('nama_sekolah', 'like', "%{$s}%")))
            ->when($request->paket, fn($q, $p) => $q->where('id_paket', $p))
            ->when($request->status, function ($q, $status) {
                $today = now()->toDateString();

                match ($status) {
                    'aktif'      => $q->where('status', 'aktif')->where('tanggal_berakhir', '>=', $today),
                    'kadaluarsa' => $q->where('status', 'aktif')->where('tanggal_berakhir', '<', $today),
                    'nonaktif'   => $q->where('status', 'nonaktif'),
                    default      => null,
                };
            })
            ->orderBy('tanggal_berakhir')
            ->paginate(10)
            ->withQueryString();

        $daftarPaket = Paket::orderBy('harga')->get();

        return view('superadmin.langganan.index', compact('langganan', 'daftarPaket'));
    }
    public function show($id)
    {
        $langganan = Langganan::with(['sekolah', 'paket'])->findOrFail($id);

        $admins = User::where('role', 'admin')
            ->where('id_sekolah', $langganan->id_sekolah)
            ->get();

        // Sisa hari (negatif jika sudah lewat)
        $sisaHari = (int) now()->startOfDay()->diffInDays($langganan->tanggal_berakhir->startOfDay(), false);

        return view('superadmin.langganan.show', compact('langganan', 'admins', 'sisaHari'));
    }

    
    
    
    
    
    public function createPaket()
    {
        return view('superadmin.langganan.paket-create');
    }

    public function storePaket(Request $request)
    {
        $validated = $request->validate([
            'nama_paket'  => ['required', 'string', 'max:50', 'unique:paket,nama_paket'],
            'batas_siswa' => ['nullable', 'integer', 'min:1'],
            'harga'       => ['required', 'integer', 'min:0'],
        ]);

        Paket::create([
            'nama_paket'  => $validated['nama_paket'],
            'batas_siswa' => $validated['batas_siswa'] ?? null, // kosong = tanpa batas
            'harga'       => $validated['harga'],
        ]);

        return redirect()
            ->route('superadmin.langganan')
            ->with('success', 'Paket berhasil ditambahkan.');
    }
}
