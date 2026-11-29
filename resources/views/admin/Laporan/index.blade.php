@extends('layouts.app')

@section('title', 'Laporan Kehadiran - AbsensiRFID')

@section('content')
    {{-- Header Halaman --}}
    <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Laporan</h1>
            <p class="text-sm text-gray-500 mt-1">Buat, Jadwalkan, dan Unduh laporan kehadiran</p>
        </div>
        <div class="text-left md:text-right">
            <span class="inline-block text-xs font-medium px-3 py-1.5 rounded-lg bg-white border border-gray-200 text-gray-600 shadow-sm">
                {{ $tanggalTampil }}
            </span>
        </div>
    </div>

    {{-- Kontainer Utama 2 Kolom --}}
    <div class="flex flex-col lg:flex-row gap-6 items-start">

        {{-- Kolom Kiri: Jenis Laporan --}}
        <div class="w-full lg:w-64 bg-white p-5 rounded-xl border border-gray-200 shadow-sm shrink-0">
            <h2 class="text-base font-semibold text-gray-800 mb-4 pb-3 border-b border-gray-100">
                Jenis Laporan
            </h2>

            <nav class="space-y-1.5" id="menuJenisLaporan">
                @foreach ($jenisLaporanList as $item)
                    @php
                        $isAktif = $jenisAktif === $item['id'];
                        $linkJenis = request()->fullUrlWithQuery(['jenis' => $item['id']]);
                    @endphp
                    <a href="{{ $linkJenis }}"
                       class="w-full text-left px-3.5 py-2.5 rounded-lg text-sm font-medium transition flex items-center justify-between {{ $isAktif ? 'bg-[#2563EB]/10 text-[#2563EB] border border-[#2563EB]/20' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border border-transparent' }}">
                        <span>{{ $item['label'] }}</span>
                        <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB] {{ $isAktif ? '' : 'hidden' }}"></span>
                    </a>
                @endforeach
            </nav>
        </div>

        {{-- Kolom Kanan: Pengaturan Laporan & Tampilan Daftar Siswa --}}
        <div class="flex-1 w-full bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex flex-col justify-between min-h-[540px]">
            <div>
                {{-- Judul Pengaturan Laporan --}}
                <div class="flex flex-wrap items-center justify-between gap-2 mb-5 pb-4 border-b border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-800" id="judulPengaturan">
                        Pengaturan Laporan - {{ \Illuminate\Support\Str::ucfirst($judulLaporan) }}
                    </h2>
                    <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Data Database
                    </span>
                </div>

                {{-- Filter Bar (Periode, Kelas, Jurusan) --}}
                <form method="GET" action="{{ url()->current() }}" id="formFilterLaporan" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <input type="hidden" name="jenis" value="{{ $jenisAktif }}">

                    <div>
                        <label for="filterPeriode" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                            Periode
                        </label>
                        <input type="date"
                               id="filterPeriode"
                               name="periode"
                               value="{{ $periode }}"
                               onchange="document.getElementById('formFilterLaporan').submit()"
                               class="w-full px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB]">
                    </div>

                    <div>
                        <label for="filterKelas" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                            Kelas
                        </label>
                        <select id="filterKelas"
                                name="id_kelas"
                                onchange="document.getElementById('formFilterLaporan').submit()"
                                class="w-full px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB]">
                            <option value="">Semua Kelas</option>
                            @foreach ($kelasList as $kelas)
                                <option value="{{ $kelas->id_kelas }}" {{ (string) $idKelas === (string) $kelas->id_kelas ? 'selected' : '' }}>
                                    {{ $kelas->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filterJurusan" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                            Jurusan
                        </label>
                        <select id="filterJurusan"
                                name="id_jurusan"
                                onchange="document.getElementById('formFilterLaporan').submit()"
                                class="w-full px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB]">
                            <option value="">Semua Jurusan</option>
                            @foreach ($jurusanList as $jurusan)
                                <option value="{{ $jurusan->id_jurusan }}" {{ (string) $idJurusan === (string) $jurusan->id_jurusan ? 'selected' : '' }}>
                                    {{ $jurusan->nama_jurusan }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>

                {{-- Subjudul Daftar Siswa --}}
                <div class="flex items-center justify-between mb-3">
                    <p class="text-sm font-medium text-gray-700" id="subjudulTabel">
                        Tampilan daftar siswa beserta keterangan kehadiran
                    </p>
                    <span class="text-xs text-gray-500" id="jumlahDataInfo">
                        Menampilkan {{ $dataLaporan->count() }} siswa
                    </span>
                </div>

                {{-- Tabel Daftar Siswa --}}
                <div class="overflow-x-auto border border-gray-200 rounded-xl">
                    <table class="w-full text-left text-sm" id="tabelLaporan">
                        <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">NIS</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Nama Siswa</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Kelas</th>
                                <th class="px-4 py-3 font-semibold text-center whitespace-nowrap">Hadir</th>
                                <th class="px-4 py-3 font-semibold text-center whitespace-nowrap">Izin / Sakit</th>
                                <th class="px-4 py-3 font-semibold text-center whitespace-nowrap">Alfa</th>
                                <th class="px-4 py-3 font-semibold text-right whitespace-nowrap">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100" id="tbodyLaporan">
                            @forelse ($dataLaporan as $row)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row['nis'] }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $row['nama_siswa'] }}</td>
                                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $row['nama_kelas'] }}</td>
                                    <td class="px-4 py-3 text-center font-semibold text-[#16434A]">{{ $row['hadir'] }}</td>
                                    <td class="px-4 py-3 text-center font-semibold text-[#2563EB]">{{ $row['izin_sakit'] }}</td>
                                    <td class="px-4 py-3 text-center font-semibold text-[#DC2626]">{{ $row['alfa'] }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        @if ($row['badge_type'] === 'success')
                                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium bg-[#16434A]/10 text-[#16434A] border border-[#16434A]/20">
                                                {{ $row['keterangan'] }}
                                            </span>
                                        @elseif ($row['badge_type'] === 'warning')
                                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium bg-[#2563EB]/10 text-[#2563EB] border border-[#2563EB]/20">
                                                {{ $row['keterangan'] }}
                                            </span>
                                        @else
                                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium bg-[#DC2626]/10 text-[#DC2626] border border-[#DC2626]/20">
                                                {{ $row['keterangan'] }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                        Tidak ada data siswa untuk filter periode, kelas, atau jurusan yang dipilih.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Footer Card: Tombol Cetak Laporan --}}
            <div class="mt-6 pt-4 border-t border-gray-100 flex flex-col md:flex-row items-center justify-between gap-4">
                <p class="text-xs text-gray-400 text-center md:text-left" id="infoFilterAktif">
                    Filter aktif: {{ $periode }} • {{ $namaKelasTerpilih }} • {{ $namaJurusanTerpilih }}
                </p>
                <button type="button" onclick="window.print()"
                    class="w-full md:w-auto px-5 py-2.5 bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak Laporan
                </button>
            </div>
        </div>
    </div>
@endsection