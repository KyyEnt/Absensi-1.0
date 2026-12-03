<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\Paket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
            'periode' => ['required', Rule::in(['bulanan', 'tahunan'])],
        ]);

        Paket::create([
            'nama_paket'  => $validated['nama_paket'],
            'batas_siswa' => $validated['batas_siswa'] ?? null, // kosong = tanpa batas
            'harga'       => $validated['harga'],
            'periode' => $validated['periode'],
        ]);

        return redirect()
            ->route('superadmin.langganan')
            ->with('success', 'Paket berhasil ditambahkan.');
    }

    public function editPaket($id)
    {
        $paket = Paket::findOrFail($id);

        return view('superadmin.langganan.paket-edit', compact('paket'));
    }

    public function updatePaket(Request $request, $id)
    {
        $paket = Paket::findOrFail($id);

        $validated = $request->validate([
            'nama_paket'  => [
                'required',
                'string',
                'max:50',
                Rule::unique('paket', 'nama_paket')->ignore($paket->id_paket, 'id_paket')
            ],
            'batas_siswa' => ['nullable', 'integer', 'min:1'],
            'harga'       => ['required', 'integer', 'min:0'],
            'periode' => ['required', Rule::in(['bulanan', 'tahunan'])],
        ]);

        $paket->update([
            'nama_paket'  => $validated['nama_paket'],
            'batas_siswa' => $validated['batas_siswa'] ?? null,
            'harga'       => $validated['harga'],
            'periode' => ['required', Rule::in(['bulanan', 'tahunan'])],
        ]);

        return redirect()
            ->route('superadmin.langganan')
            ->with('success', 'Paket berhasil diperbarui.');
    }

    public function destroyPaket($id)
    {
        $paket = Paket::findOrFail($id);

        if (Langganan::where('id_paket', $paket->id_paket)->exists()) {
            return redirect()
                ->route('superadmin.langganan')
                ->with('error', 'Paket "' . $paket->nama_paket . '" masih dipakai langganan sekolah, jadi tidak bisa dihapus.');
        }

        $paket->delete();

        return redirect()
            ->route('superadmin.langganan')
            ->with('success', 'Paket berhasil dihapus.');
    }
}
