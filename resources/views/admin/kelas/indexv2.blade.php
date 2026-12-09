@extends('layouts.app')

@section('title', 'Data Kelas - AbsensiRFID')

@section('content')
@php
    $qsFull = collect($filters)->only(['tingkat', 'id_jurusan', 'urutan', 'search'])->filter()->all();
    $adaFilter = filled($filters['tingkat'] ?? null) || filled($filters['id_jurusan'] ?? null) || filled($filters['search'] ?? null);
    $bukaModal = $errors->any() && old('_form') === 'tambah_kelas';
    $bukaModalEdit = $errors->any() && old('_form') === 'edit_kelas';
    $bukaModalJurusan = $errors->has('nama_jurusan') && old('_form') === 'lihat_jurusan';
    $editIdLama = old('id_kelas');
@endphp

<div class="max-w-7xl mx-auto w-full space-y-6 pb-8">

    <!-- 1. Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-gray-200">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">Data Kelas</h1>
            <p class="text-sm text-gray-500 mt-0.5">
                Kelola rombongan belajar, jurusan, wali kelas, dan jumlah anggota siswa.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.guru.index') }}"
               class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition">
                Halaman Guru
            </a>
            <a href="{{ route('admin.kelas.export', $qsFull) }}"
               class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition">
                Ekspor CSV
            </a>
            <button type="button" id="btnTambahKelas"
                    class="inline-flex items-center px-4 py-2 bg-[#2563EB] text-white rounded-lg text-sm font-medium hover:bg-blue-700 shadow-sm transition cursor-pointer">
                + Tambah Kelas
            </button>
        </div>
    </div>

    <!-- Notifikasi -->
    @if (session('success'))
        <div class="px-4 py-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm flex items-center justify-between gap-3" id="alertSukses">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="document.getElementById('alertSukses').remove()"
                    class="text-emerald-700 hover:text-emerald-950 font-bold text-lg leading-none cursor-pointer" aria-label="Tutup">&times;</button>
        </div>
    @endif

    @if ($errors->has('nama_jurusan'))
        <div class="px-4 py-3.5 bg-red-50 border border-red-200 text-red-800 rounded-xl text-sm flex items-center justify-between gap-3" id="alertJurusan">
            <span>{{ $errors->first('nama_jurusan') }}</span>
            <button type="button" onclick="document.getElementById('alertJurusan').remove()"
                    class="text-red-700 hover:text-red-950 font-bold text-lg leading-none cursor-pointer" aria-label="Tutup">&times;</button>
        </div>
    @endif

    <!-- 2. Ringkasan Data Kelas -->
    @if (isset($ringkasan))
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Total Kelas</p>
                <p class="text-xl font-bold text-gray-900 mt-1">{{ $ringkasan['kelas'] ?? 0 }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Total Siswa Terdaftar</p>
                <p class="text-xl font-bold text-blue-600 mt-1">{{ $ringkasan['siswa'] ?? 0 }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Kelas Ber-Wali Kelas</p>
                <p class="text-xl font-bold text-emerald-700 mt-1">{{ $ringkasan['wali_kelas'] ?? 0 }}</p>
            </div>
        </div>
    @endif

    <!-- 3. Jurusan Sekolah (Tambah Cepat & Kelola) -->
    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 pb-4 border-b border-gray-100">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">Jurusan Sekolah</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Tambah jurusan baru atau klik singkatan jurusan untuk langsung membuat kelas.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <span class="text-xs font-medium text-gray-500">{{ $jurusanList->count() }} jurusan terdaftar</span>
                <button type="button" id="btnLihatJurusan"
                        class="px-3.5 py-1.5 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer">
                    Kelola Jurusan
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.jurusan.store') }}" class="mt-4 flex flex-col sm:flex-row gap-2.5">
            @csrf

            @if ($isSuperAdmin && isset($sekolahList) && $sekolahList->isNotEmpty())
                <select name="id_sekolah" required
                        class="px-3.5 py-2 text-sm border border-gray-300 rounded-lg bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Pilih sekolah</option>
                    @foreach ($sekolahList as $sekolah)
                        <option value="{{ $sekolah->id_sekolah }}" @selected(old('id_sekolah') == $sekolah->id_sekolah)>
                            {{ $sekolah->nama_sekolah }}
                        </option>
                    @endforeach
                </select>
            @endif

            <input type="text"
                   name="nama_jurusan"
                   value="{{ old('_form') !== 'lihat_jurusan' ? old('nama_jurusan') : '' }}"
                   maxlength="100"
                   required
                   placeholder="Nama jurusan baru, contoh: Rekayasa Perangkat Lunak"
                   class="flex-1 px-3.5 py-2 text-sm border border-gray-300 rounded-lg bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">

            <button type="submit"
                    class="px-4 py-2 bg-gray-900 text-white rounded-lg text-sm font-medium hover:bg-gray-800 transition cursor-pointer shrink-0">
                + Simpan Jurusan
            </button>
        </form>

        @if ($jurusanList->isNotEmpty())
            <div class="mt-3.5 pt-3 border-t border-gray-100 flex items-center gap-2 flex-wrap">
                <span class="text-xs text-gray-400 mr-1">Pintasan buat kelas:</span>
                @foreach ($jurusanList as $jrsChip)
                    <button type="button"
                            data-pilih-jurusan-tambah="{{ $jrsChip->id_jurusan }}"
                            title="Buat kelas baru untuk jurusan {{ $jrsChip->nama_jurusan }}"
                            class="px-2.5 py-1 rounded-md text-xs font-medium bg-gray-100 text-gray-700 hover:bg-blue-50 hover:text-blue-700 border border-gray-200/80 transition cursor-pointer">
                        {{ $jrsChip->singkatan_efektif ?? $jrsChip->nama_jurusan }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <!-- 4. Filter Tingkat, Jurusan, Urutan & Pencarian Realtime -->
    <form method="GET" action="{{ route('admin.kelas') }}" id="filterForm"
          class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div>
                <label for="filterTingkat" class="block text-xs font-semibold text-gray-600 mb-1.5">
                    Tingkat Kelas
                </label>
                <select name="tingkat" id="filterTingkat" aria-label="Filter tingkat kelas"
                        class="auto-submit w-full text-sm font-medium text-gray-800 bg-gray-50 px-3 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                    <option value="" @selected(($filters['tingkat'] ?? '') === '')>Semua Tingkat (X, XI, XII)</option>
                    @foreach ($tingkatList as $tingkat)
                        <option value="{{ $tingkat }}" @selected(($filters['tingkat'] ?? '') === $tingkat)>
                            Kelas {{ $tingkat }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filterJurusan" class="block text-xs font-semibold text-gray-600 mb-1.5">
                    Jurusan
                </label>
                <select name="id_jurusan" id="filterJurusan" aria-label="Filter jurusan"
                        class="auto-submit w-full text-sm font-medium text-gray-800 bg-gray-50 px-3 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                    <option value="">Semua Jurusan</option>
                    @foreach ($jurusanList as $jurusan)
                        <option value="{{ $jurusan->id_jurusan }}" @selected((string) ($filters['id_jurusan'] ?? '') === (string) $jurusan->id_jurusan)>
                            {{ $jurusan->nama_jurusan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filterUrutan" class="block text-xs font-semibold text-gray-600 mb-1.5">
                    Urutkan
                </label>
                <select name="urutan" id="filterUrutan" aria-label="Urutkan"
                        class="auto-submit w-full text-sm font-medium text-gray-800 bg-gray-50 px-3 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                    <option value="nama" @selected(($filters['urutan'] ?? 'nama') === 'nama')>Nama Kelas (A–Z)</option>
                    <option value="jumlah_siswa" @selected(($filters['urutan'] ?? '') === 'jumlah_siswa')>Jumlah Siswa Terbanyak</option>
                    <option value="jurusan" @selected(($filters['urutan'] ?? '') === 'jurusan')>Jurusan (A–Z)</option>
                </select>
            </div>
        </div>

        <!-- Baris Pencarian Realtime -->
        <div class="pt-3.5 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="relative flex-1">
                <input type="search"
                       name="search"
                       id="inputCariRealtime"
                       value="{{ $filters['search'] ?? '' }}"
                       autocomplete="off"
                       placeholder="Ketik nama kelas, jurusan, atau nama wali kelas untuk menyaring otomatis..."
                       class="w-full px-4 py-2 pr-9 text-sm text-gray-800 border border-gray-300 rounded-lg bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="button"
                        id="btnBersihkanCari"
                        title="Hapus kata kunci"
                        class="{{ filled($filters['search'] ?? null) ? '' : 'hidden' }} absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-lg leading-none cursor-pointer">
                    &times;
                </button>
            </div>

            <span id="infoHasilRealtime" class="text-xs font-medium text-gray-500 whitespace-nowrap"></span>

            @if ($adaFilter)
                <a href="{{ route('admin.kelas') }}"
                   class="text-xs font-semibold text-blue-600 hover:text-blue-800 underline underline-offset-2 whitespace-nowrap">
                    Reset Filter
                </a>
            @endif
        </div>
    </form>

    <!-- 5. Tabel Data Kelas -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm" id="tabelDataKelas">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold w-14">No</th>
                        <th class="px-5 py-3.5 font-semibold">Nama Kelas</th>
                        <th class="px-5 py-3.5 font-semibold">Jurusan</th>
                        <th class="px-5 py-3.5 font-semibold">Wali Kelas</th>
                        <th class="px-5 py-3.5 font-semibold text-center">Jumlah Siswa</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700" id="tbodyDataKelas">
                    @forelse ($kelasList as $index => $kelas)
                        @php
                            $detailUrl  = route('admin.kelas.show', $kelas->id_kelas);
                            $updateUrl  = route('admin.kelas.update', $kelas->id_kelas);
                            $destroyUrl = route('admin.kelas.destroy', $kelas->id_kelas);
                            $rombelVal  = $kelas->rombel ?? '';
                        @endphp
                        <tr class="row-kelas hover:bg-gray-50/90 transition cursor-pointer"
                            data-search-text="{{ mb_strtolower(($kelas->nama_kelas ?? '') . ' ' . ($kelas->nama_jurusan ?? '') . ' ' . ($kelas->nama_wali_kelas ?? '') . ' ' . ($kelas->tingkat_kelas ?? '')) }}"
                            onclick="window.location='{{ $detailUrl }}'">
                            <td class="px-5 py-3.5 text-gray-500">{{ $kelasList->firstItem() + $index }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-gray-900">{{ $kelas->nama_kelas }}</p>
                                @if (!empty($kelas->angkatan))
                                    <p class="text-xs text-gray-400">Angkatan {{ $kelas->angkatan }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-gray-600">{{ $kelas->nama_jurusan ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-gray-700">
                                @if (!empty($kelas->nama_guru))
                                    <span class="font-medium text-gray-800">{{ $kelas->nama_guru }}</span>
                                @else
                                    <span class="text-xs text-gray-400 italic">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                    {{ $kelas->jumlah_siswa }} Siswa
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap" onclick="event.stopPropagation()">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ $detailUrl }}"
                                       class="px-3 py-1.5 text-xs font-medium border border-gray-300 rounded-lg bg-white text-gray-700 hover:bg-gray-100 transition">
                                        Anggota
                                    </a>
                                    <button type="button"
                                            class="btn-edit-kelas px-3 py-1.5 text-xs font-medium border border-blue-200 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 transition cursor-pointer"
                                            data-id="{{ $kelas->id_kelas }}"
                                            data-action="{{ $updateUrl }}"
                                            data-sekolah="{{ $kelas->id_sekolah ?? '' }}"
                                            data-jurusan="{{ $kelas->id_jurusan ?? '' }}"
                                            data-nama-jurusan="{{ $kelas->nama_jurusan ?? '' }}"
                                            data-guru="{{ $kelas->id_guru ?? '' }}"
                                            data-tingkat="{{ $kelas->tingkat_kelas ?? ($filters['tingkat'] ?: 'X') }}"
                                            data-rombel="{{ $rombelVal }}"
                                            data-nama="{{ $kelas->nama_kelas }}"
                                            data-angkatan="{{ $kelas->angkatan ?? '' }}">
                                        Edit
                                    </button>
                                    <form method="POST"
                                          action="{{ $destroyUrl }}"
                                          class="inline-block"
                                          data-confirm-delete
                                          data-title="Hapus kelas"
                                          data-item="{{ $kelas->nama_kelas }}"
                                          data-text="Kelas :item akan dihapus beserta data anggota kelasnya">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 text-xs font-medium border border-red-200 rounded-lg bg-white text-red-600 hover:bg-red-50 transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr id="rowKosongAwal">
                            <td colspan="6" class="px-6 py-12 text-center">
                                @if ($adaFilter)
                                    <p class="font-medium text-gray-700">Tidak ada kelas yang cocok dengan filter</p>
                                    <p class="text-sm text-gray-500 mt-1">Ubah tingkat, jurusan, atau kata kunci pencarian.</p>
                                @else
                                    <p class="font-medium text-gray-700">Belum ada data kelas</p>
                                    <p class="text-sm text-gray-500 mt-1">Klik "+ Tambah Kelas" untuk membuat kelas baru.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse

                    <tr id="rowKosongRealtime" class="hidden">
                        <td colspan="6" class="px-6 py-12 text-center">
                            <p class="font-medium text-gray-700">Tidak ada kelas yang cocok dengan kata kunci</p>
                            <p class="text-sm text-gray-500 mt-1">Coba ketik nama kelas, jurusan, atau wali kelas lain.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-5 py-3.5 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm text-gray-600 bg-gray-50">
            <div>
                @if ($kelasList->total() > 0)
                    Menampilkan {{ $kelasList->firstItem() }}–{{ $kelasList->lastItem() }} dari {{ $kelasList->total() }} kelas
                @else
                    Menampilkan 0 dari 0 kelas
                @endif
            </div>

            @if ($kelasList->hasPages())
                <div class="flex items-center gap-1">
                    @if ($kelasList->onFirstPage())
                        <span class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-400 bg-gray-100 cursor-not-allowed">Sebelumnya</span>
                    @else
                        <a href="{{ $kelasList->previousPageUrl() }}"
                           class="px-3 py-1.5 border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 rounded-md">Sebelumnya</a>
                    @endif

                    @for ($halaman = 1; $halaman <= $kelasList->lastPage(); $halaman++)
                        @if ($halaman === $kelasList->currentPage())
                            <span class="px-3 py-1.5 border border-[#2563EB] bg-[#2563EB] text-white rounded-md font-medium">{{ $halaman }}</span>
                        @else
                            <a href="{{ $kelasList->url($halaman) }}"
                               class="px-3 py-1.5 border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 rounded-md">{{ $halaman }}</a>
                        @endif
                    @endfor

                    @if ($kelasList->hasMorePages())
                        <a href="{{ $kelasList->nextPageUrl() }}"
                           class="px-3 py-1.5 border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 rounded-md">Selanjutnya</a>
                    @else
                        <span class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-400 bg-gray-100 cursor-not-allowed">Selanjutnya</span>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Kelola Jurusan (Edit & Hapus) -->
<div id="modalLihatJurusan"
     class="fixed inset-0 z-50 {{ $bukaModalJurusan ? 'flex' : 'hidden' }} items-center justify-center p-4 bg-gray-900/40"
     role="dialog" aria-modal="true" aria-labelledby="judulModalLihatJurusan">
    <div class="w-full max-w-lg bg-white rounded-xl shadow-xl border border-gray-200 overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <div>
                <h2 id="judulModalLihatJurusan" class="text-lg font-semibold text-gray-900">Kelola Jurusan</h2>
                <p class="text-xs text-gray-500 mt-0.5">Total {{ $jurusanList->count() }} jurusan terdaftar</p>
            </div>
            <button type="button" data-tutup-jurusan
                    class="text-gray-400 hover:text-gray-700 text-2xl leading-none cursor-pointer" aria-label="Tutup">&times;</button>
        </div>

        <div class="p-6 max-h-[65vh] overflow-y-auto space-y-2.5">
            @forelse ($jurusanList as $jurusanItem)
                <div class="p-3 rounded-lg border border-gray-200 bg-gray-50/70">
                    <div id="jurusanView-{{ $jurusanItem->id_jurusan }}" class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium text-gray-800">
                            {{ $jurusanItem->nama_jurusan }}
                            @if (!empty($jurusanItem->singkatan_efektif))
                                <span class="ml-1.5 text-xs font-semibold text-blue-600">({{ $jurusanItem->singkatan_efektif }})</span>
                            @endif
                        </span>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    onclick="toggleEditJurusan({{ $jurusanItem->id_jurusan }}, true)"
                                    class="px-2.5 py-1 text-xs font-medium bg-white border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100 transition cursor-pointer">
                                Edit
                            </button>
                            <form method="POST"
                                  action="{{ route('admin.jurusan.destroy', $jurusanItem->id_jurusan) }}"
                                  data-confirm-delete
                                  data-title="Hapus jurusan"
                                  data-item="{{ $jurusanItem->nama_jurusan }}"
                                  data-text="Jurusan :item akan dihapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-2.5 py-1 text-xs font-medium bg-white border border-red-200 rounded-md text-red-600 hover:bg-red-50 transition cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    <form id="jurusanEdit-{{ $jurusanItem->id_jurusan }}"
                          method="POST"
                          action="{{ route('admin.jurusan.update', $jurusanItem->id_jurusan) }}"
                          class="hidden flex items-center gap-2">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_form" value="lihat_jurusan">
                        <input type="text"
                               name="nama_jurusan"
                               value="{{ $jurusanItem->nama_jurusan }}"
                               maxlength="100"
                               required
                               class="flex-1 px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit"
                                class="px-3 py-1.5 text-xs font-medium bg-[#2563EB] text-white rounded-lg hover:bg-blue-700 transition cursor-pointer">
                            Simpan
                        </button>
                        <button type="button"
                                onclick="toggleEditJurusan({{ $jurusanItem->id_jurusan }}, false)"
                                class="px-2.5 py-1.5 text-xs font-medium bg-white border border-gray-300 text-gray-600 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                            Batal
                        </button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-6">Belum ada jurusan yang ditambahkan.</p>
            @endforelse
        </div>

        <div class="px-6 py-3 bg-gray-50 border-t border-gray-200 flex justify-end">
            <button type="button" data-tutup-jurusan
                    class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- Modal Tambah Kelas -->
<div id="modalTambahKelas"
     class="fixed inset-0 z-50 {{ $bukaModal ? 'flex' : 'hidden' }} items-center justify-center p-4 bg-gray-900/40"
     role="dialog" aria-modal="true" aria-labelledby="judulModalKelas">
    <div class="w-full max-w-md bg-white rounded-xl shadow-xl border border-gray-200">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h2 id="judulModalKelas" class="text-lg font-semibold text-gray-900">Tambah Kelas Baru</h2>
            <button type="button" data-tutup-modal
                    class="text-gray-400 hover:text-gray-700 text-2xl leading-none cursor-pointer" aria-label="Tutup">&times;</button>
        </div>

        <form method="POST" action="{{ route('admin.kelas.store') }}" class="px-6 py-5 space-y-4">
            @csrf
            <input type="hidden" name="_form" value="tambah_kelas">

            @if ($isSuperAdmin)
                <div>
                    <label for="id_sekolah" class="block text-sm font-medium text-gray-700 mb-1">Sekolah</label>
                    <select id="id_sekolah" name="id_sekolah" required
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih sekolah</option>
                        @foreach ($sekolahList as $sekolah)
                            <option value="{{ $sekolah->id_sekolah }}" @selected(old('id_sekolah') == $sekolah->id_sekolah)>
                                {{ $sekolah->nama_sekolah }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_sekolah') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label for="id_jurusan" class="block text-sm font-medium text-gray-700 mb-1">
                    Jurusan <span class="text-red-500">*</span>
                </label>
                <select id="id_jurusan" name="id_jurusan" required
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="" data-singkatan="">-- Pilih Jurusan --</option>
                    @foreach ($jurusanList as $jrs)
                        <option value="{{ $jrs->id_jurusan }}"
                                data-singkatan="{{ $jrs->singkatan_efektif ?? '' }}"
                                @selected(old('id_jurusan') == $jrs->id_jurusan)>
                            {{ $jrs->nama_jurusan }} ({{ $jrs->singkatan_efektif ?? '-' }})
                        </option>
                    @endforeach
                </select>
                @error('id_jurusan') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            @if (isset($guruList) && $guruList->isNotEmpty())
                <div>
                    <label for="id_guru" class="block text-sm font-medium text-gray-700 mb-1">Wali Kelas</label>
                    <select id="id_guru" name="id_guru"
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Wali Kelas (Opsional) --</option>
                        @foreach ($guruList as $guru)
                            <option value="{{ $guru->id_guru }}" @selected(old('id_guru') == $guru->id_guru)>
                                {{ $guru->nama_guru }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_guru') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="tingkat_kelas" class="block text-sm font-medium text-gray-700 mb-1">Tingkat</label>
                    <select id="tingkat_kelas" name="tingkat_kelas" required
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach ($tingkatList as $tingkat)
                            <option value="{{ $tingkat }}" @selected(old('tingkat_kelas', $filters['tingkat'] ?: 'X') === $tingkat)>
                                {{ $tingkat }}
                            </option>
                        @endforeach
                    </select>
                    @error('tingkat_kelas') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="rombel" class="block text-sm font-medium text-gray-700 mb-1">
                        Rombel <span class="text-xs text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <input id="rombel" type="text" name="rombel" value="{{ old('rombel', '1') }}" maxlength="20"
                           placeholder="1 / A"
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="nama_kelas" class="block text-sm font-medium text-gray-700 mb-1">Nama Kelas</label>
                    <input id="nama_kelas" type="text" name="nama_kelas" value="{{ old('nama_kelas') }}" maxlength="50"
                           placeholder="Otomatis dari jurusan, misal: X RPL 1"
                           class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 {{ $errors->has('nama_kelas') ? 'border-red-400' : 'border-gray-300' }}">
                    @error('nama_kelas') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="angkatan" class="block text-sm font-medium text-gray-700 mb-1">Angkatan</label>
                    <input id="angkatan" type="text" name="angkatan" value="{{ old('angkatan') }}" maxlength="10"
                           placeholder="2026/2027"
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('angkatan') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <p class="text-xs text-gray-500">
                Nama kelas tersusun otomatis dari tingkat + singkatan jurusan + rombel jika dikosongkan.
            </p>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" data-tutup-modal
                        class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-[#2563EB] text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition cursor-pointer">
                    Simpan Kelas
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kelas -->
<div id="modalEditKelas"
     class="fixed inset-0 z-50 {{ $bukaModalEdit ? 'flex' : 'hidden' }} items-center justify-center p-4 bg-gray-900/40"
     role="dialog" aria-modal="true" aria-labelledby="judulModalEditKelas">
    <div class="w-full max-w-md bg-white rounded-xl shadow-xl border border-gray-200">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h2 id="judulModalEditKelas" class="text-lg font-semibold text-gray-900">Edit Data Kelas</h2>
            <button type="button" data-tutup-edit-modal
                    class="text-gray-400 hover:text-gray-700 text-2xl leading-none cursor-pointer" aria-label="Tutup">&times;</button>
        </div>

        <form id="formEditKelas"
              method="POST"
              action="{{ $editIdLama ? route('admin.kelas.update', $editIdLama) : '#' }}"
              class="px-6 py-5 space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="edit_kelas">
            <input type="hidden" id="edit_id_kelas" name="id_kelas" value="{{ $editIdLama }}">

            @if ($isSuperAdmin)
                <div>
                    <label for="edit_id_sekolah" class="block text-sm font-medium text-gray-700 mb-1">Sekolah</label>
                    <select id="edit_id_sekolah" name="id_sekolah" required
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih sekolah</option>
                        @foreach ($sekolahList as $sekolah)
                            <option value="{{ $sekolah->id_sekolah }}" @selected(old('id_sekolah') == $sekolah->id_sekolah)>
                                {{ $sekolah->nama_sekolah }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_sekolah') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label for="edit_id_jurusan" class="block text-sm font-medium text-gray-700 mb-1">
                    Jurusan <span class="text-red-500">*</span>
                </label>
                <select id="edit_id_jurusan" name="id_jurusan" required
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="" data-singkatan="" data-nama-jurusan="">-- Pilih Jurusan --</option>
                    @foreach ($jurusanList as $jrs)
                        <option value="{{ $jrs->id_jurusan }}"
                                data-singkatan="{{ $jrs->singkatan_efektif ?? '' }}"
                                data-nama-jurusan="{{ $jrs->nama_jurusan }}"
                                @selected(old('id_jurusan') == $jrs->id_jurusan)>
                            {{ $jrs->nama_jurusan }} ({{ $jrs->singkatan_efektif ?? '-' }})
                        </option>
                    @endforeach
                </select>
                @error('id_jurusan') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            @if (isset($guruList) && $guruList->isNotEmpty())
                <div>
                    <label for="edit_id_guru" class="block text-sm font-medium text-gray-700 mb-1">Wali Kelas</label>
                    <select id="edit_id_guru" name="id_guru"
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Wali Kelas --</option>
                        @foreach ($guruList as $guru)
                            <option value="{{ $guru->id_guru }}" @selected(old('id_guru') == $guru->id_guru)>
                                {{ $guru->nama_guru }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_guru') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="edit_tingkat_kelas" class="block text-sm font-medium text-gray-700 mb-1">Tingkat</label>
                    <select id="edit_tingkat_kelas" name="tingkat_kelas" required
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach ($tingkatList as $tingkat)
                            <option value="{{ $tingkat }}" @selected(old('tingkat_kelas') === $tingkat)>
                                {{ $tingkat }}
                            </option>
                        @endforeach
                    </select>
                    @error('tingkat_kelas') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="edit_rombel" class="block text-sm font-medium text-gray-700 mb-1">
                        Rombel <span class="text-xs text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <input id="edit_rombel" type="text" name="rombel" value="{{ old('rombel') }}" maxlength="20"
                           placeholder="1 / A"
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="edit_nama_kelas" class="block text-sm font-medium text-gray-700 mb-1">Nama Kelas</label>
                    <input id="edit_nama_kelas" type="text" name="nama_kelas" value="{{ old('nama_kelas') }}" maxlength="50" required
                           class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 {{ $bukaModalEdit && $errors->has('nama_kelas') ? 'border-red-400' : 'border-gray-300' }}">
                    @if ($bukaModalEdit)
                        @error('nama_kelas') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    @endif
                </div>

                <div>
                    <label for="edit_angkatan" class="block text-sm font-medium text-gray-700 mb-1">Angkatan</label>
                    <input id="edit_angkatan" type="text" name="angkatan" value="{{ old('angkatan') }}" maxlength="10"
                           placeholder="2026/2027"
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @if ($bukaModalEdit)
                        @error('angkatan') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    @endif
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" data-tutup-edit-modal
                        class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-[#2563EB] text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleEditJurusan(id, isEdit) {
        const viewEl = document.getElementById('jurusanView-' + id);
        const editEl = document.getElementById('jurusanEdit-' + id);
        if (!viewEl || !editEl) return;

        if (isEdit) {
            viewEl.classList.add('hidden');
            editEl.classList.remove('hidden');
            const input = editEl.querySelector('input[name="nama_jurusan"]');
            if (input) input.focus();
        } else {
            editEl.classList.add('hidden');
            viewEl.classList.remove('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const filterForm = document.getElementById('filterForm');

        document.querySelectorAll('#filterForm .auto-submit').forEach(function (el) {
            el.addEventListener('change', function () {
                filterForm?.submit();
            });
        });

        // Pencarian Realtime pada tabel
        const inputCariRealtime = document.getElementById('inputCariRealtime');
        const btnBersihkanCari = document.getElementById('btnBersihkanCari');
        const infoHasilRealtime = document.getElementById('infoHasilRealtime');
        const rowKosongRealtime = document.getElementById('rowKosongRealtime');
        const rowsKelas = Array.from(document.querySelectorAll('#tbodyDataKelas .row-kelas'));
        let timerSyncUrl = null;

        function saringRealtime() {
            const kata = (inputCariRealtime?.value || '').trim().toLowerCase();
            if (btnBersihkanCari) {
                btnBersihkanCari.classList.toggle('hidden', kata === '');
            }

            if (rowsKelas.length === 0) {
                if (infoHasilRealtime) infoHasilRealtime.textContent = '';
                return;
            }

            let tampil = 0;
            rowsKelas.forEach(function (tr) {
                const teks = (tr.dataset.searchText || '').toLowerCase();
                const cocok = kata === '' || teks.includes(kata);
                tr.classList.toggle('hidden', !cocok);
                if (cocok) tampil++;
            });

            if (rowKosongRealtime) {
                rowKosongRealtime.classList.toggle('hidden', tampil > 0 || kata === '');
            }

            if (infoHasilRealtime) {
                infoHasilRealtime.textContent = kata !== ''
                    ? `Cocok di halaman ini: ${tampil} kelas`
                    : '';
            }
        }

        function jadwalkanSinkronisasiUrl() {
            if (!filterForm) return;
            clearTimeout(timerSyncUrl);
            timerSyncUrl = setTimeout(function () {
                const params = new URLSearchParams(new FormData(filterForm));
                const queryString = params.toString();
                const targetUrl = filterForm.action + (queryString ? '?' + queryString : '');
                window.history.replaceState({}, '', targetUrl);
            }, 350);
        }

        inputCariRealtime?.addEventListener('input', function () {
            saringRealtime();
            jadwalkanSinkronisasiUrl();
        });

        inputCariRealtime?.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(timerSyncUrl);
                filterForm?.submit();
            }
        });

        btnBersihkanCari?.addEventListener('click', function () {
            if (!inputCariRealtime) return;
            inputCariRealtime.value = '';
            saringRealtime();
            inputCariRealtime.focus();
            jadwalkanSinkronisasiUrl();
        });

        saringRealtime();

        // Auto-fill nama kelas pada modal Tambah
        const selectJurusan = document.getElementById('id_jurusan');
        const selectTingkat = document.getElementById('tingkat_kelas');
        const inputRombel = document.getElementById('rombel');
        const inputNamaKelas = document.getElementById('nama_kelas');
        let dieditManual = false;

        inputNamaKelas?.addEventListener('input', function () {
            dieditManual = this.value.trim() !== '';
        });

        function isiNamaKelas(force) {
            if (!inputNamaKelas || (dieditManual && !force)) return;
            const opt = selectJurusan?.options[selectJurusan.selectedIndex];
            const singkatan = opt ? (opt.dataset.singkatan || '').trim() : '';
            if (!singkatan) return;
            const tingkat = (selectTingkat?.value || '').trim();
            const rombel = (inputRombel?.value || '').trim();
            inputNamaKelas.value = [tingkat, singkatan, rombel].filter(Boolean).join(' ');
        }

        selectJurusan?.addEventListener('change', function () {
            dieditManual = false;
            isiNamaKelas(true);
        });
        selectTingkat?.addEventListener('change', function () {
            isiNamaKelas(false);
        });
        inputRombel?.addEventListener('input', function () {
            isiNamaKelas(false);
        });

        // Modal Tambah Kelas
        const modal = document.getElementById('modalTambahKelas');
        if (modal) {
            const buka = function () {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                isiNamaKelas(false);
            };
            const tutup = function () {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            document.getElementById('btnTambahKelas')?.addEventListener('click', buka);

            document.querySelectorAll('[data-pilih-jurusan-tambah]').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    if (selectJurusan) {
                        selectJurusan.value = this.dataset.pilihJurusanTambah || '';
                    }
                    dieditManual = false;
                    buka();
                    isiNamaKelas(true);
                });
            });

            modal.querySelectorAll('[data-tutup-modal]').forEach(function (el) {
                el.addEventListener('click', tutup);
            });
            modal.addEventListener('click', function (e) {
                if (e.target === modal) tutup();
            });
        }

        // Modal Edit Kelas
        const modalEdit = document.getElementById('modalEditKelas');
        const formEditKelas = document.getElementById('formEditKelas');
        const editIdKelas = document.getElementById('edit_id_kelas');
        const editSekolah = document.getElementById('edit_id_sekolah');
        const editJurusan = document.getElementById('edit_id_jurusan');
        const editGuru = document.getElementById('edit_id_guru');
        const editTingkat = document.getElementById('edit_tingkat_kelas');
        const editRombel = document.getElementById('edit_rombel');
        const editNamaKelas = document.getElementById('edit_nama_kelas');
        const editAngkatan = document.getElementById('edit_angkatan');
        let sedangMengisiEdit = false;
        let editDieditManual = {{ $bukaModalEdit ? 'true' : 'false' }};

        function pilihOpsiJurusan(idJurusan, namaJurusan, namaKelas) {
            if (!editJurusan) return;

            if (idJurusan) {
                const matchById = Array.from(editJurusan.options).find(o => o.value === String(idJurusan));
                if (matchById) {
                    editJurusan.value = matchById.value;
                    return;
                }
            }

            if (namaJurusan) {
                const target = namaJurusan.trim().toLowerCase();
                for (const opt of editJurusan.options) {
                    const optNama = (opt.dataset.namaJurusan || '').trim().toLowerCase();
                    const optText = (opt.textContent || '').trim().toLowerCase();
                    if (optNama === target || optText.startsWith(target)) {
                        editJurusan.value = opt.value;
                        return;
                    }
                }
            }

            if (namaKelas) {
                const bagianKelas = namaKelas.trim().toUpperCase().split(/\s+/);
                for (const opt of editJurusan.options) {
                    const singkatan = (opt.dataset.singkatan || '').trim().toUpperCase();
                    if (singkatan && bagianKelas.includes(singkatan)) {
                        editJurusan.value = opt.value;
                        return;
                    }
                }
            }

            editJurusan.value = '';
        }

        function ekstrakRombelDariNama(namaKelas, tingkat, singkatan) {
            let sisa = (namaKelas || '').trim();
            if (!sisa) return '';

            if (tingkat && sisa.toLowerCase().startsWith(tingkat.trim().toLowerCase())) {
                sisa = sisa.slice(tingkat.trim().length).trim();
            }
            if (singkatan) {
                const regexSingkatan = new RegExp('^' + singkatan.trim().replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\b', 'i');
                sisa = sisa.replace(regexSingkatan, '').trim();
            }

            return sisa;
        }

        editNamaKelas?.addEventListener('input', function () {
            if (sedangMengisiEdit) return;
            editDieditManual = this.value.trim() !== '';
        });

        function isiEditNamaKelas(force) {
            if (sedangMengisiEdit || !editNamaKelas || (editDieditManual && !force)) return;
            const opt = editJurusan?.options[editJurusan.selectedIndex];
            const singkatan = opt ? (opt.dataset.singkatan || '').trim() : '';
            if (!singkatan) return;
            const tingkat = (editTingkat?.value || '').trim();
            const rombel = (editRombel?.value || '').trim();
            editNamaKelas.value = [tingkat, singkatan, rombel].filter(Boolean).join(' ');
        }

        editJurusan?.addEventListener('change', function () {
            if (sedangMengisiEdit) return;
            editDieditManual = false;
            isiEditNamaKelas(true);
        });
        editTingkat?.addEventListener('change', function () {
            if (sedangMengisiEdit) return;
            isiEditNamaKelas(false);
        });
        editRombel?.addEventListener('input', function () {
            if (sedangMengisiEdit) return;
            isiEditNamaKelas(false);
        });

        if (modalEdit && formEditKelas) {
            const tutupEdit = function () {
                modalEdit.classList.add('hidden');
                modalEdit.classList.remove('flex');
            };

            document.querySelectorAll('.btn-edit-kelas').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    sedangMengisiEdit = true;

                    const namaKelasVal = this.dataset.nama || '';
                    const tingkatVal   = this.dataset.tingkat || '';
                    const jurusanVal   = this.dataset.jurusan || '';
                    const namaJurVal   = this.dataset.namaJurusan || '';

                    formEditKelas.action = this.dataset.action || '#';
                    if (editIdKelas) editIdKelas.value = this.dataset.id || '';
                    if (editSekolah) editSekolah.value = this.dataset.sekolah || '';
                    if (editGuru) editGuru.value = this.dataset.guru || '';
                    if (editTingkat) editTingkat.value = tingkatVal;
                    if (editNamaKelas) editNamaKelas.value = namaKelasVal;
                    if (editAngkatan) editAngkatan.value = this.dataset.angkatan || '';

                    pilihOpsiJurusan(jurusanVal, namaJurVal, namaKelasVal);

                    const optDipilih = editJurusan?.options[editJurusan.selectedIndex];
                    const singkatanDipilih = optDipilih ? (optDipilih.dataset.singkatan || '').trim() : '';
                    const rombelVal = this.dataset.rombel || ekstrakRombelDariNama(namaKelasVal, tingkatVal, singkatanDipilih);
                    if (editRombel) editRombel.value = rombelVal;

                    editDieditManual = true;
                    sedangMengisiEdit = false;

                    modalEdit.classList.remove('hidden');
                    modalEdit.classList.add('flex');
                });
            });

            modalEdit.querySelectorAll('[data-tutup-edit-modal]').forEach(function (el) {
                el.addEventListener('click', tutupEdit);
            });
            modalEdit.addEventListener('click', function (e) {
                if (e.target === modalEdit) tutupEdit();
            });
        }

        // Modal Kelola Jurusan
        const modalJurusan = document.getElementById('modalLihatJurusan');
        if (modalJurusan) {
            const bukaJurusan = function () {
                modalJurusan.classList.remove('hidden');
                modalJurusan.classList.add('flex');
            };
            const tutupJurusan = function () {
                modalJurusan.classList.add('hidden');
                modalJurusan.classList.remove('flex');
            };

            document.getElementById('btnLihatJurusan')?.addEventListener('click', bukaJurusan);
            modalJurusan.querySelectorAll('[data-tutup-jurusan]').forEach(function (el) {
                el.addEventListener('click', tutupJurusan);
            });
            modalJurusan.addEventListener('click', function (e) {
                if (e.target === modalJurusan) tutupJurusan();
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                ['modalTambahKelas', 'modalEditKelas', 'modalLihatJurusan'].forEach(function (id) {
                    const el = document.getElementById(id);
                    if (el) {
                        el.classList.add('hidden');
                        el.classList.remove('flex');
                    }
                });
            }
        });
    });
</script>
@endpush