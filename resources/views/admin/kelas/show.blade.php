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

    @if (session('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm flex items-center justify-between" id="alertSuksesShow">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="document.getElementById('alertSuksesShow').remove()"
                    class="text-green-700 hover:text-green-900 font-bold" aria-label="Tutup">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Bulk Insert Siswa ke Kelas -->
    @if (isset($calonSiswa) && $calonSiswa->isNotEmpty())
        <form method="POST" action="{{ route('admin.kelas.siswa.bulk', $kelas->id_kelas) }}"
              class="mb-6 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            @csrf
            <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gray-50">
                <div>
                    <h2 class="font-semibold text-gray-900">Masukkan Siswa ke Kelas</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Centang satu atau beberapa siswa sekaligus untuk ditambahkan ke {{ $kelas->nama_kelas }}.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <input type="text" id="cariCalonSiswa" placeholder="Cari nama / NIS..."
                           class="px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button type="submit"
                            class="px-4 py-1.5 bg-[#2563EB] text-white rounded-lg text-sm font-medium hover:bg-blue-700 active:scale-95 transition cursor-pointer shrink-0">
                        + Masukkan (<span id="countCalonDipilih">0</span>)
                    </button>
                </div>
            </div>

            <div class="p-4 max-h-60 overflow-y-auto divide-y divide-gray-100">
                <div class="pb-2.5 mb-1 flex items-center justify-between text-xs text-gray-600">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none font-medium">
                        <input type="checkbox" id="checkAllCalon"
                               class="rounded border-gray-300 text-[#2563EB] focus:ring-blue-500">
                        <span>Pilih semua yang tampil</span>
                    </label>
                    <span>{{ $calonSiswa->count() }} siswa tersedia</span>
                </div>

                @foreach ($calonSiswa as $calon)
                    <label class="calon-item flex items-center justify-between py-2 px-2 hover:bg-gray-50 rounded cursor-pointer"
                           data-filter="{{ mb_strtolower($calon->nama_siswa . ' ' . $calon->nis . ' ' . ($calon->nisn ?? '')) }}">
                        <span class="inline-flex items-center gap-3 text-sm text-gray-800">
                            <input type="checkbox" name="siswa_ids[]" value="{{ $calon->id_siswa }}"
                                   class="calon-cb rounded border-gray-300 text-[#2563EB] focus:ring-blue-500">
                            <span class="font-medium">{{ $calon->nama_siswa }}</span>
                            <span class="font-mono text-xs text-gray-500">({{ $calon->nis }})</span>
                        </span>
                        <span class="text-xs text-gray-500">{{ $calon->jenis_kelamin }}</span>
                    </label>
                @endforeach
            </div>
        </form>
    @endif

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
                                <p class="text-sm text-gray-500 mt-1">Tambahkan siswa ke kelas ini lewat form di atas atau menu Data Siswa.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const cariInput = document.getElementById('cariCalonSiswa');
        const checkAll = document.getElementById('checkAllCalon');
        const countEl = document.getElementById('countCalonDipilih');
        const items = Array.from(document.querySelectorAll('.calon-item'));
        const cbs = Array.from(document.querySelectorAll('.calon-cb'));

        function refreshCount() {
            if (countEl) {
                countEl.textContent = cbs.filter(function (cb) {
                    return cb.checked;
                }).length;
            }
        }

        cariInput?.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            items.forEach(function (item) {
                const match = !q || (item.dataset.filter || '').includes(q);
                item.classList.toggle('hidden', !match);
            });
            if (checkAll) checkAll.checked = false;
        });

        checkAll?.addEventListener('change', function () {
            const checked = this.checked;
            items.forEach(function (item) {
                if (item.classList.contains('hidden')) return;
                const cb = item.querySelector('.calon-cb');
                if (cb) cb.checked = checked;
            });
            refreshCount();
        });

        cbs.forEach(function (cb) {
            cb.addEventListener('change', refreshCount);
        });
    });
</script>
@endpush