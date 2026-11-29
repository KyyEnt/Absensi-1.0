@extends('layouts.app')

@section('title', 'Detail Siswa - Absensi Sekolah')

@section('content')
    <!-- Area Konten Utama: Judul & Breadcrumb -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 mb-1">Detail Siswa</h1>
            <p class="text-sm text-gray-500 mb-1">Dashboard / Siswa / Detail</p>
            <p class="text-sm text-gray-600">Informasi lengkap data siswa</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.siswa') }}" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
                Kembali
            </a>
            <a href="{{ route('admin.siswa.edit', $siswa->id_siswa) }}" class="px-4 py-2 bg-[#2563EB] text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                Edit Data
            </a>
        </div>
    </div>

    <!-- Container Utama Card -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-200 bg-gray-50 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">{{ $siswa->nama_siswa ?? '-' }}</h2>
                <p class="text-sm text-gray-500 font-mono">NIS: {{ $siswa->nis ?? '-' }} &bull; NISN: {{ $siswa->nisn ?? '-' }}</p>
            </div>
            <div>
                @if(strtolower($siswa->status_siswa ?? '') === 'aktif')
                    <span class="inline-flex text-[#097706] font-medium items-center gap-1.5 text-xs bg-green-50 border border-green-200 px-3 py-1 rounded-full">
                        <span class="w-2 h-2 rounded-full bg-[#097706]"></span> Aktif
                    </span>
                @else
                    <span class="inline-flex text-[#DC2626] font-medium items-center gap-1.5 text-xs bg-red-50 border border-red-200 px-3 py-1 rounded-full">
                        <span class="w-2 h-2 rounded-full bg-[#DC2626]"></span> {{ $siswa->status_siswa ?? 'Nonaktif' }}
                    </span>
                @endif
            </div>
        </div>

        <div class="p-6">
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-5 text-sm">
                <div>
                    <dt class="text-gray-500 mb-1">Jenis Kelamin</dt>
                    <dd class="font-medium text-gray-900">{{ $siswa->jenis_kelamin ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">Tanggal Lahir</dt>
                    <dd class="font-medium text-gray-900">
                        {{ !empty($siswa->tgl_lahir) ? \Carbon\Carbon::parse($siswa->tgl_lahir)->translatedFormat('d F Y') : '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">Kelas</dt>
                    <dd class="font-medium text-gray-900">{{ $siswa->nama_kelas ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">Jurusan</dt>
                    <dd class="font-medium text-gray-900">{{ $siswa->nama_jurusan ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">Wali Kelas</dt>
                    <dd class="font-medium text-gray-900">{{ $siswa->nama_guru ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">Sekolah</dt>
                    <dd class="font-medium text-gray-900">{{ $siswa->nama_sekolah ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">Email</dt>
                    <dd class="font-medium text-gray-900">{{ $siswa->email ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">No. Telepon</dt>
                    <dd class="font-medium text-gray-900">{{ $siswa->no_telp ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">Kode RFID</dt>
                    <dd class="font-mono font-medium text-gray-900">{{ $siswa->rfid_code ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">Orang Tua / Wali</dt>
                    <dd class="font-medium text-gray-900">{{ $siswa->nama_ortu ?? '-' }} ({{ $siswa->no_telp_ortu ?? '-' }})</dd>
                </div>
                <div class="md:col-span-2">
                    <dt class="text-gray-500 mb-1">Alamat Siswa</dt>
                    <dd class="font-medium text-gray-900">{{ $siswa->alamat_siswa ?? '-' }}</dd>
                </div>
            </dl>
        </div>
    </div>
@endsection