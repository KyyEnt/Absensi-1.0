@extends('layouts.app_admin')

@section('title', 'Langganan')

@section('content')
    <div class="max-w-6xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Langganan / Paket</h1>
            <p class="text-sm text-gray-500">Daftar sekolah yang berlangganan beserta paketnya.</p>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">


            {{-- Tabel Langganan --}}
            <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm">
                {{-- Toolbar --}}
                <form method="GET" action="{{ route('superadmin.langganan') }}"
                    class="p-4 border-b border-gray-200 bg-gray-50 rounded-t-xl flex gap-3 flex-wrap items-center">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="cari nama sekolah"
                        class="flex-1 min-w-[180px] px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">

                    <select name="paket" onchange="this.form.submit()"
                        class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        <option value="">paket</option>
                        @foreach ($daftarPaket as $p)
                            <option value="{{ $p->id_paket }}" @selected((string) request('paket') === (string) $p->id_paket)>
                                {{ $p->nama_paket }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status" onchange="this.form.submit()"
                        class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        <option value="">status</option>
                        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                        <option value="kadaluarsa" @selected(request('status') === 'kadaluarsa')>Kadaluarsa</option>
                        <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                    </select>
                </form>

                <div class="overflow-x-auto p-2">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 text-left">Sekolah</th>
                                <th class="px-4 py-3 text-left">Paket</th>
                                <th class="px-4 py-3 text-left">Batas Siswa</th>
                                <th class="px-4 py-3 text-left">Berakhir</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-left">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            @forelse ($langganan as $l)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-4 py-3 font-medium">{{ $l->sekolah->nama_sekolah ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="px-2.5 py-1 rounded-full text-xs font-medium bg-[#2563EB]/10 text-[#2563EB]">
                                            {{ $l->paket->nama_paket ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $l->paket?->batas_siswa ? number_format($l->paket->batas_siswa, 0, ',', '.') : 'Tanpa batas' }}
                                    </td>
                                    <td class="px-4 py-3">{{ $l->tanggal_berakhir->translatedFormat('d M Y') }}</td>
                                    <td class="px-4 py-3">
                                        @switch($l->status_tampil)
                                            @case('aktif')
                                                <span
                                                    class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-[#16434A]/10 text-[#16434A] border border-[#16434A]/20">Aktif</span>
                                            @break

                                            @case('kadaluarsa')
                                                <span
                                                    class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800 border border-amber-200">Kadaluarsa</span>
                                            @break

                                            @default
                                                <span
                                                    class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500 border border-gray-200">Nonaktif</span>
                                        @endswitch
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('superadmin.langganan.show', $l->id_langganan) }}"
                                            class="px-3 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-medium transition inline-flex items-center gap-1">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>Detail</span>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">
                                            Belum ada data langganan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($langganan->hasPages())
                        <div class="p-4 border-t border-gray-200">
                            {{ $langganan->links() }}
                        </div>
                    @endif
                </div>

                {{-- Daftar Paket --}}
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 h-fit">
                    <div class="flex items-center gap-2 mb-4">
                        <i data-lucide="package" class="w-5 h-5 text-[#2563EB]"></i>
                        <h2 class="text-base font-semibold text-gray-800">Daftar Paket</h2>
                    </div>

                    <div class="space-y-3">
                        @forelse ($daftarPaket as $p)
                            <div class="p-3 border border-gray-200 rounded-lg">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-semibold text-gray-800">{{ $p->nama_paket }}</p>
                                        <span
                                            class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-gray-100 text-gray-600">
                                            {{ ucfirst($p->periode) }}
                                        </span>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            {{ $p->batas_siswa ? number_format($p->batas_siswa, 0, ',', '.') . ' siswa' : 'Tanpa batas siswa' }}
                                            &middot;
                                            {{ $p->harga > 0 ? 'Rp ' . number_format($p->harga, 0, ',', '.') . ' / ' . $p->satuan_periode : 'Gratis' }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        <a href="{{ route('superadmin.paket.edit', $p->id_paket) }}" title="Edit"
                                            class="p-1.5 rounded-md bg-amber-100 hover:bg-amber-200 text-amber-800 transition">
                                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                        </a>

                                        <form action="{{ route('superadmin.paket.destroy', $p->id_paket) }}" method="POST"
                                            data-confirm-delete data-title="Hapus Paket?" data-item="{{ $p->nama_paket }}"
                                            data-text="Paket :item akan dihapus permanen.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus"
                                                class="p-1.5 rounded-md bg-red-100 hover:bg-red-200 text-red-700 transition">
                                                <i data-lucide="trash" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-400">Belum ada paket.</p>
                        @endforelse

                        <a href="{{ route('superadmin.paket.create') }}"
                            class="mt-4 w-full py-2 px-4 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-sm font-medium transition flex items-center justify-center gap-2">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>Tambah Paket</span>
                        </a>
                    </div>

                </div>
            </div>
        @endsection
