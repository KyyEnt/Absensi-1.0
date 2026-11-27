@extends('layouts.app')

@section('title', 'Detail ' . $kelas->nama_kelas . ' - AbsensiRFID')

@section('content')
@php
    $labelAlpa = $isHariIni ? 'Belum hadir' : 'Alpa';
    $masaDepan = $tanggal->isFuture();
    $meta = array_filter([
        $jurusan,
        $kelas->angkatan ? 'Angkatan ' . $kelas->angkatan : null,
        $waliKelas ? 'Wali kelas: ' . $waliKelas : null,
    ]);
    $persen = ($ringkasan['total'] > 0 && ! $masaDepan) ? (int) round($ringkasan['hadir'] / $ringkasan['total'] * 100) : null;
@endphp
<div class="max-w-7xl mx-auto w-full">

    <a href="{{ route('admin.kelas', ['tanggal' => $tanggal->toDateString()]) }}"
       class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-[#2563EB] mb-4 transition">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        Kembali ke rekap kelas
    </a>

    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">{{ $kelas->nama_kelas }}</h1>
            @if ($meta)
                <p class="text-sm text-gray-500 mt-1">{{ implode(' | ', $meta) }}</p>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.kelas.show', $kelas->id_kelas) }}" class="flex items-center gap-2">
            <label for="tanggal" class="text-sm text-gray-600">Tanggal</label>
            <input id="tanggal" type="date" name="tanggal" value="{{ $tanggal->toDateString() }}" max="{{ now()->toDateString() }}"
                   onchange="this.form.submit()"
                   class="text-sm text-gray-700 bg-white px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </form>
    </div>

    @if ($masaDepan)
        <div class="mb-6 p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-sm flex items-center gap-2">
            <i data-lucide="calendar-clock" class="w-4 h-4 shrink-0"></i>
            Tanggal ini belum berlangsung, jadi belum ada data kehadiran.
        </div>
    @endif

    <!-- Ringkasan -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-gray-500">Jumlah siswa</p>
            <p class="text-3xl font-semibold text-gray-900 mt-2">{{ $ringkasan['total'] }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-gray-500">Hadir</p>
            <p class="text-3xl font-semibold text-[#097706] mt-2">{{ $ringkasan['hadir'] }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ $persen !== null ? $persen . '% dari kelas' : 'Belum ada data' }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-gray-500">Izin / Sakit</p>
            <p class="text-3xl font-semibold text-orange-500 mt-2">{{ $ringkasan['izin'] }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-gray-500">{{ $labelAlpa }}</p>
            <p class="text-3xl font-semibold text-[#DC2626] mt-2">{{ $ringkasan['alpa'] }}</p>
        </div>
    </div>

    <!-- Daftar siswa -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="font-semibold text-gray-900">Daftar siswa</h2>
            <span class="text-sm text-gray-500">{{ $tanggal->locale('id')->translatedFormat('l, d F Y') }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                    <tr>
                        <th class="px-6 py-3.5 font-medium w-14">No</th>
                        <th class="px-6 py-3.5 font-medium">NIS</th>
                        <th class="px-6 py-3.5 font-medium">Nama siswa</th>
                        <th class="px-6 py-3.5 font-medium">Jenis kelamin</th>
                        <th class="px-6 py-3.5 font-medium">Status</th>
                        <th class="px-6 py-3.5 font-medium">Jam masuk</th>
                        <th class="px-6 py-3.5 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse ($siswa as $i => $row)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-gray-500">{{ $i + 1 }}</td>
                            <td class="px-6 py-4 font-mono text-gray-700">{{ $row->nis }}</td>
                            <td class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">{{ $row->nama_siswa }}</td>
                            <td class="px-6 py-4 text-gray-600">{{ $row->jenis_kelamin }}</td>
                            <td class="px-6 py-4">
                                @switch($row->status)
                                    @case('hadir')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-green-50 text-[#097706] text-xs font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#097706]"></span> Hadir
                                        </span>
                                        @break
                                    @case('izin')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-orange-50 text-orange-600 text-xs font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span> {{ $row->jenis_izin }}
                                        </span>
                                        @break
                                    @case('alpa')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-red-50 text-[#DC2626] text-xs font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#DC2626]"></span> {{ $labelAlpa }}
                                        </span>
                                        @break
                                    @default
                                        <span class="text-gray-400">-</span>
                                @endswitch
                            </td>
                            <td class="px-6 py-4 tabular-nums text-gray-600">
                                {{ $row->waktu_masuk ? \Carbon\Carbon::parse($row->waktu_masuk)->format('H:i') : '-' }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.siswa.show', $row->id_siswa) }}"
                                   class="inline-block px-3 py-1.5 text-xs font-medium border border-gray-300 rounded bg-white text-gray-600 hover:bg-gray-100 transition">
                                    Profil siswa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <i data-lucide="users" class="w-8 h-8 text-gray-300 mx-auto mb-3"></i>
                                <p class="font-medium text-gray-700">Kelas ini belum punya siswa</p>
                                <p class="text-sm text-gray-500 mt-1">Tambahkan siswa ke kelas ini lewat menu Data Siswa.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
