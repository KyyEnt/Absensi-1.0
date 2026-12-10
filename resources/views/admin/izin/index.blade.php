@extends('layouts.app')

@section('title', 'Perizinan Siswa - AbsensiRFID')

@section('content')
    <div class="max-w-7xl mx-auto w-full">

        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Perizinan Siswa</h1>
                <p class="text-sm text-gray-500 mt-1">Kelola pengajuan sakit, izin, dispensasi, dan alpha siswa.</p>
            </div>
        </div>

        {{-- Ringkasan Status --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Pending</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ $ringkasan['pending'] ?? 0 }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Disetujui</p>
                <p class="text-2xl font-bold text-[#097706] mt-1">{{ $ringkasan['disetujui'] ?? 0 }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Ditolak</p>
                <p class="text-2xl font-bold text-[#DC2626] mt-1">{{ $ringkasan['ditolak'] ?? 0 }}</p>
            </div>
        </div>

        @if (session('success'))
            <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm flex items-center justify-between"
                id="alertIzin">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="document.getElementById('alertIzin').remove()"
                    class="font-bold">&times;</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            {{-- Kolom Kiri: Form Input Perizinan Baru --}}
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
                <h2 class="text-base font-semibold text-gray-900 mb-4 pb-2 border-b border-gray-100">
                    Input Perizinan Siswa
                </h2>

                <form action="{{ route('admin.izin.store') }}" method="POST" enctype="multipart/form-data"
                    class="space-y-4">
                    @csrf

                    <div>
                        <label for="id_anggota_kelas" class="block text-sm font-medium text-gray-700 mb-1">
                            Siswa & Kelas <span class="text-red-500">*</span>
                        </label>
                        <select id="id_anggota_kelas" name="id_anggota_kelas" required
                            class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                            <option value="">-- Pilih Siswa --</option>
                            @foreach ($anggotaKelasList as $ak)
                                <option value="{{ $ak->id_anggota_kelas }}"
                                    {{ old('id_anggota_kelas') == $ak->id_anggota_kelas ? 'selected' : '' }}>
                                    {{ $ak->nama_siswa }} ({{ $ak->nis }}) — {{ $ak->nama_kelas ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="jenis_izin" class="block text-sm font-medium text-gray-700 mb-1">
                            Jenis Izin <span class="text-red-500">*</span>
                        </label>
                        <select id="jenis_izin" name="jenis_izin" required
                            class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                            @foreach ($jenisList as $jenis)
                                <option value="{{ $jenis }}"
                                    {{ old('jenis_izin', 'Izin') === $jenis ? 'selected' : '' }}>
                                    {{ $jenis }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="tanggal_mulai" class="block text-sm font-medium text-gray-700 mb-1">
                                Tanggal Mulai <span class="text-red-500">*</span>
                            </label>
                            <input type="date" id="tanggal_mulai" name="tanggal_mulai"
                                value="{{ old('tanggal_mulai', now()->toDateString()) }}" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        </div>

                        <div>
                            <label for="tanggal_selesai" class="block text-sm font-medium text-gray-700 mb-1">
                                Tanggal Selesai <span class="text-red-500">*</span>
                            </label>
                            <input type="date" id="tanggal_selesai" name="tanggal_selesai"
                                value="{{ old('tanggal_selesai', now()->toDateString()) }}" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        </div>
                    </div>

                    <div>
                        <label for="catatan" class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
                        <textarea id="catatan" name="catatan" rows="3"
                            placeholder="Contoh: Demam / surat dokter / keperluan keluarga..."
                            class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">{{ old('catatan') }}</textarea>
                    </div>

                    <div>
                        <label for="bukti_dokumen" class="block text-sm font-medium text-gray-700 mb-1">Bukti Dokumen
                            (Opsional)</label>
                        <input type="file" id="bukti_dokumen" name="bukti_dokumen" accept=".jpg,.jpeg,.png,.pdf"
                            class="w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-gray-300 file:text-xs file:font-medium file:bg-gray-50 file:text-gray-700 hover:file:bg-gray-100">
                    </div>

                    <button type="submit"
                        class="w-full py-2 bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition cursor-pointer">
                        Simpan Perizinan
                    </button>
                </form>
            </div>

            {{-- Kolom Kanan: Daftar Perizinan --}}
            <div class="lg:col-span-2 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                <div class="p-4 border-b border-gray-200 bg-gray-50">
                    <form method="GET" action="{{ route('admin.izin.index') }}" class="flex flex-wrap gap-3">
                        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                            placeholder="Cari nama siswa / NIS / catatan..."
                            class="flex-1 min-w-[180px] px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">

                        <select name="id_kelas" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="">Semua Kelas</option>
                            @foreach ($kelasList as $k)
                                <option value="{{ $k->id_kelas }}"
                                    {{ (string) ($filters['id_kelas'] ?? '') === (string) $k->id_kelas ? 'selected' : '' }}>
                                    {{ $k->nama_kelas }}
                                </option>
                            @endforeach
                        </select>

                        <select name="jenis_izin" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="">Semua Jenis</option>
                            @foreach ($jenisList as $jenis)
                                <option value="{{ $jenis }}"
                                    {{ ($filters['jenis_izin'] ?? '') === $jenis ? 'selected' : '' }}>
                                    {{ $jenis }}
                                </option>
                            @endforeach
                        </select>

                        <select name="status_izin" class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="">Semua Status</option>
                            @foreach ($statusList as $st)
                                <option value="{{ $st }}"
                                    {{ ($filters['status_izin'] ?? '') === $st ? 'selected' : '' }}>
                                    {{ $st }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit"
                            class="px-4 py-2 bg-gray-100 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition">
                            Filter
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 text-xs uppercase">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Siswa</th>
                                <th class="px-5 py-3 font-semibold">Jenis & Tanggal</th>
                                <th class="px-5 py-3 font-semibold text-center">Status</th>
                                <th class="px-5 py-3 font-semibold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($izinList as $item)
                                @php
                                    $tglMulai = \Carbon\Carbon::parse($item->tanggal_mulai)->format('d/m/Y');
                                    $tglSelesai = \Carbon\Carbon::parse($item->tanggal_selesai)->format('d/m/Y');
                                    $rentangTgl = $tglMulai === $tglSelesai ? $tglMulai : "{$tglMulai} - {$tglSelesai}";
                                @endphp
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium text-gray-900">{{ $item->nama_siswa }}</p>
                                        <p class="text-xs text-gray-500">
                                            {{ $item->nama_kelas ?? '-' }} • {{ $item->catatan ?: 'Tanpa catatan' }}
                                            @if (!empty($item->bukti_dokumen))
                                                - <a href="{{ asset('storage/' . $item->bukti_dokumen) }}"
                                                    target="_blank" class="text-[#2563EB] underline">Bukti</a>
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="font-semibold text-gray-800">{{ $item->jenis_izin }}</span>
                                        <p class="text-xs text-gray-500">{{ $rentangTgl }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        @if ($item->status_izin === 'Disetujui')
                                            <span
                                                class="px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-[#097706] border border-green-200">
                                                Disetujui
                                            </span>
                                        @elseif ($item->status_izin === 'Ditolak')
                                            <span
                                                class="px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-[#DC2626] border border-red-200">
                                                Ditolak
                                            </span>
                                        @else
                                            <span
                                                class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                                Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap space-x-1">
                                        <a href="{{ route('admin.izin.edit', $item->id_izin) }}"
                                            class="btn-edit-kelas px-3 py-1.5 text-xs font-medium border border-blue-200 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 transition cursor-pointer">
                                            Edit
                                        </a>
                                            <form action="{{ route('admin.izin.destroy', $item->id_izin) }}"
                                                method="POST" class="inline"
                                                onsubmit="return confirm('Hapus data perizinan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="px-2.5 py-1 text-xs font-medium bg-white border border-red-200 rounded-md text-red-600 hover:bg-red-50 transition cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-gray-500">Belum ada data
                                        perizinan siswa.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-gray-200">
                    {{ $izinList->links() }}
                </div>
            </div>

        </div>
    </div>
@endsection
