@extends('layouts.app')

@section('title', 'Detail ' . $kelas->nama_kelas . ' - AbsensiRFID')

@section('content')
@php
    $meta = array_filter([
        $jurusan,
        $kelas->angkatan ? 'Angkatan ' . $kelas->angkatan : null,
        $waliKelas ? 'Wali kelas: ' . $waliKelas : null,
    ]);
@endphp
<div class="max-w-7xl mx-auto w-full">

    <a href="{{ route('admin.kelas') }}"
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
    </div>

    <!-- Daftar Siswa Murni -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between bg-gray-50">
            <h2 class="font-semibold text-gray-900">Daftar Siswa Terdaftar</h2>
            <span class="text-xs bg-blue-100 text-blue-700 px-3 py-1 rounded-full font-medium">
                Total: {{ $siswa->count() }} Siswa
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                    <tr>
                        <th class="px-6 py-3.5 font-medium w-14">No</th>
                        <th class="px-6 py-3.5 font-medium">NIS / NISN</th>
                        <th class="px-6 py-3.5 font-medium">Nama Siswa</th>
                        <th class="px-6 py-3.5 font-medium">Jenis Kelamin</th>
                        <th class="px-6 py-3.5 font-medium">No. Telepon</th>
                        <th class="px-6 py-3.5 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse ($siswa as $i => $row)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-gray-500">{{ $i + 1 }}</td>
                            <td class="px-6 py-4 font-mono text-gray-700">{{ $row->nis }} / {{ $row->nisn ?? '-' }}</td>
                            <td class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">{{ $row->nama_siswa }}</td>
                            <td class="px-6 py-4 text-gray-600">{{ $row->jenis_kelamin }}</td>
                            <td class="px-6 py-4 text-gray-600">{{ $row->no_telp ?? '-' }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.siswa.show', $row->id_siswa) }}"
                                   class="inline-block px-3 py-1.5 text-xs font-medium border border-gray-300 rounded bg-white text-gray-600 hover:bg-gray-100 transition">
                                    Profil Siswa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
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