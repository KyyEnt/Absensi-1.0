@extends('layouts.app')

@section('title', 'Absensi Hari Ini - AbsensiRFID')

@section('content')
    <!-- Judul Halaman -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 uppercase tracking-wide">Absensi Harian</h1>
            <p class="text-sm text-gray-500 mt-1">
                Tanggal data: {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}
            </p>
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">

        <!-- Baris Filter / Pencarian -->
        <div class="p-4 border-b border-gray-200 bg-gray-50">
            <form method="GET" action="{{ route('admin.absensi') }}" class="flex flex-wrap gap-4 items-center">

                <!-- Filter Hari (Tanggal) -->
                <div>
                    <input type="date"
                           name="tanggal"
                           value="{{ $tanggal }}"
                           class="px-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                </div>

                <!-- Filter Kelas -->
                <div>
                    <select name="id_kelas" class="px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        <option value="">Semua Kelas</option>
                        @foreach($kelasList as $kelas)
                            <option value="{{ $kelas->id_kelas }}" {{ (string) request('id_kelas') === (string) $kelas->id_kelas ? 'selected' : '' }}>
                                {{ $kelas->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Jurusan -->
                <div>
                    <select name="id_jurusan" class="px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        <option value="">Semua Jurusan</option>
                        @foreach($jurusanList as $jurusan)
                            <option value="{{ $jurusan->id_jurusan }}" {{ (string) request('id_jurusan') === (string) $jurusan->id_jurusan ? 'selected' : '' }}>
                                {{ $jurusan->nama_jurusan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Search by NIS / Nama -->
                <div class="flex-1 min-w-[200px]">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Search by NIS / Nama..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                </div>

                <!-- Tombol Cari -->
                <button type="submit" class="px-5 py-2 bg-[#2563EB] text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                    Terapkan
                </button>
                <a href="{{ route('admin.absensi') }}" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
                    Reset
                </a>
            </form>
        </div>

        <!-- Tabel Absensi -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-white border-b-2 border-gray-800 text-gray-700 uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Siswa</th>
                        <th class="px-6 py-4 font-semibold">Kelas</th>
                        <th class="px-6 py-4 font-semibold">Masuk</th>
                        <th class="px-6 py-4 font-semibold">Pulang</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                        <th class="px-4 py-4 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($absensiData as $row)
                        @php
                            $tapMasuk = $row->absensi->first();
                            $tapPulang = $row->absensi->count() > 1 ? $row->absensi->last() : null;
                            $izinRow = ($izinByAnggota[$row->id_anggota_kelas] ?? collect())->first();
                        @endphp
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4">
                                <p class="font-medium text-gray-900">{{ $row->siswa->nama_siswa ?? '-' }}</p>
                                <p class="text-xs text-gray-500">NIS: {{ $row->siswa->nis ?? '-' }}</p>
                            </td>
                            <td class="px-6 py-4 text-gray-700">
                                {{ $row->kelas->nama_kelas ?? '-' }}
                            </td>

                            <!-- Kolom Masuk -->
                            <td class="px-6 py-4 font-mono text-gray-600">
                                {{ $tapMasuk ? \Carbon\Carbon::parse($tapMasuk->waktu_absensi)->format('H:i') : '--:--' }}
                            </td>

                            <!-- Kolom Pulang -->
                            <td class="px-6 py-4 font-mono text-gray-600">
                                {{ $tapPulang ? \Carbon\Carbon::parse($tapPulang->waktu_absensi)->format('H:i') : '--:--' }}
                            </td>

                            <!-- Kolom Status -->
                            <td class="px-6 py-4">
                                @if($tapMasuk)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-[#16434A]/10 text-[#16434A] border border-[#16434A]/20">
                                        Hadir
                                    </span>
                                @elseif($izinRow && $izinRow->status_izin === 'Disetujui')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700 border border-blue-200">
                                        {{ $izinRow->jenis_izin }}
                                    </span>
                                @elseif($izinRow && $izinRow->status_izin === 'Pending')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800 border border-amber-200">
                                        {{ $izinRow->jenis_izin }} (Pending)
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-700 border border-red-200">
                                        Belum Tap
                                    </span>
                                @endif
                            </td>

                            <!-- Tombol Aksi -->
                            <td class="px-4 py-4 text-center">
                                @if($row->siswa)
                                    <a href="{{ route('admin.siswa.show', $row->siswa->id_siswa) }}"
                                       title="Lihat Detail Siswa"
                                       class="inline-flex items-center justify-center text-gray-500 hover:text-gray-900 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>
                                @else
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">Tidak ada data siswa / absensi yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-gray-200">
            {{ $absensiData->links() }}
        </div>
    </div>
@endsection