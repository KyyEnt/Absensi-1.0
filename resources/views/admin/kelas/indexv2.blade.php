@extends('layouts.app')

@section('title', 'Rekap Kelas - AbsensiRFID')

@section('content')
@php
    $qs = collect($filters)->only(['tanggal', 'id_jurusan', 'urutan', 'search'])->filter()->all();
    $qsFull = collect($filters)->only(['tanggal', 'tingkat', 'id_jurusan', 'urutan', 'search'])->filter()->all();
    $labelAlpa = $isHariIni ? 'Belum Hadir' : 'Alpa';
    $adaFilter = filled($filters['id_jurusan'] ?? null) || filled($filters['search'] ?? null);
    $bukaModal = $errors->any() && old('_form') === 'tambah_kelas';
    $bukaModalJurusan = $errors->has('nama_jurusan') && old('_form') === 'lihat_jurusan';
@endphp
<div class="max-w-7xl mx-auto w-full">

    <!-- Header & Action Buttons -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Rekap Kelas</h1>
            <p class="text-sm text-gray-500 mt-1">{{ $tanggal->locale('id')->translatedFormat('l, d F Y') }}</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.kelas.export', $qsFull) }}"
               class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 active:scale-95 shadow-sm transition">
                Ekspor
            </a>
            <button type="button" id="btnTambahKelas"
                    class="px-4 py-2 bg-[#2563EB] text-white rounded-lg text-sm font-medium hover:bg-blue-700 active:scale-95 shadow-sm transition cursor-pointer">
                + Tambah
            </button>
            <button type="button" id="btnCari"
                    class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 active:scale-95 shadow-sm transition cursor-pointer">
                Cari
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm flex items-center justify-between" id="alertSukses">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="document.getElementById('alertSukses').remove()"
                    class="text-green-700 hover:text-green-900 font-bold" aria-label="Tutup">&times;</button>
        </div>
    @endif

    @if ($errors->has('nama_jurusan'))
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm flex items-center justify-between" id="alertJurusan">
            <span>{{ $errors->first('nama_jurusan') }}</span>
            <button type="button" onclick="document.getElementById('alertJurusan').remove()"
                    class="text-red-700 hover:text-red-900 font-bold" aria-label="Tutup">&times;</button>
        </div>
    @endif

    @if ($isMasaDepan)
        <div class="mb-6 p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-sm">
            Tanggal ini belum berlangsung, jadi belum ada data kehadiran.
        </div>
    @endif

    <!-- Bagian Tambah Jurusan & Tombol Lihat Jurusan -->
    <div class="mb-6 bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
            <div>
                <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Jurusan Sekolah</h2>
                <p class="text-xs text-gray-500">Tambah jurusan baru agar muncul pada pembuatan kelas, filter jurusan, dan penempatan siswa.</p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <span class="text-xs font-semibold text-gray-600">{{ $jurusanList->count() }} jurusan</span>
                <button type="button"
                        id="btnLihatJurusan"
                        class="px-3 py-1.5 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-100 active:scale-95 transition cursor-pointer">
                    Lihat Jurusan
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.jurusan.store') }}" class="flex flex-col sm:flex-row gap-3">
            @csrf

            @if ($isSuperAdmin && isset($sekolahList) && $sekolahList->isNotEmpty())
                <select name="id_sekolah" required
                        class="px-3 py-2 text-sm border border-gray-300 rounded-lg bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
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
                    class="px-4 py-2 bg-[#2563EB] text-white rounded-lg text-sm font-medium hover:bg-blue-700 active:scale-95 shadow-sm transition cursor-pointer shrink-0">
                + Tambah Jurusan
            </button>
        </form>
    </div>

    <!-- Grade Tabs & Filters -->
    <form method="GET" action="{{ route('admin.kelas') }}" id="filterForm"
          class="mb-8 bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
        <input type="hidden" name="tingkat" value="{{ $filters['tingkat'] }}">

        <div class="flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4">
            <div class="flex items-center gap-2" id="gradeTabs">
                @foreach ($tingkatList as $tingkat)
                    @php $aktif = $filters['tingkat'] === $tingkat; @endphp
                    <a href="{{ route('admin.kelas', array_merge($qs, ['tingkat' => $tingkat])) }}"
                       class="grade-btn px-4 py-2 rounded-lg border font-semibold text-sm transition {{ $aktif ? 'border-blue-600 bg-blue-50 text-blue-600' : 'border-gray-300 bg-white text-gray-600 hover:bg-gray-100' }}">
                        {{ $tingkat }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                <input type="date" name="tanggal" value="{{ $filters['tanggal'] }}" max="{{ now()->toDateString() }}"
                       aria-label="Tanggal rekap"
                       class="auto-submit text-sm font-medium text-gray-700 bg-gray-50 px-3 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500">

                <select name="id_jurusan" id="filterJurusan" aria-label="Filter jurusan"
                        class="auto-submit text-sm font-medium text-gray-700 bg-gray-50 px-3 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer max-w-[16rem]">
                    <option value="">jurusan: semua</option>
                    @foreach ($jurusanList as $jurusan)
                        <option value="{{ $jurusan->id_jurusan }}" @selected((string) ($filters['id_jurusan'] ?? '') === (string) $jurusan->id_jurusan)>
                            jurusan: {{ $jurusan->nama_jurusan }}
                        </option>
                    @endforeach
                </select>

                <select name="urutan" id="filterUrutan" aria-label="Urutkan"
                        class="auto-submit text-sm font-medium text-gray-700 bg-gray-50 px-3 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                    <option value="nama" @selected($filters['urutan'] === 'nama')>urutkan: nama kelas</option>
                    <option value="terendah" @selected($filters['urutan'] === 'terendah')>urutkan: kehadiran terendah</option>
                    <option value="tertinggi" @selected($filters['urutan'] === 'tertinggi')>urutkan: kehadiran tertinggi</option>
                </select>
            </div>
        </div>

        <div id="barisCari"
             class="{{ filled($filters['search'] ?? null) ? 'flex' : 'hidden' }} items-center gap-3 mt-4 pt-4 border-t border-gray-100">
            <input type="search" name="search" id="inputCari" value="{{ $filters['search'] ?? '' }}"
                   placeholder="Cari nama kelas, lalu tekan Enter..."
                   class="flex-1 px-4 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            <button type="submit"
                    class="px-4 py-2 bg-[#2563EB] text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition">
                Cari
            </button>
            @if ($adaFilter)
                <a href="{{ route('admin.kelas', array_filter(['tanggal' => $filters['tanggal'], 'tingkat' => $filters['tingkat']])) }}"
                   class="text-sm text-gray-500 hover:text-gray-800 underline underline-offset-2 whitespace-nowrap">
                    Atur ulang
                </a>
            @endif
        </div>
    </form>

    <!-- Tabel Rekap Kelas -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs tracking-wider">
                    <tr>
                        <th class="px-6 py-4 font-semibold">No</th>
                        <th class="px-6 py-4 font-semibold">Nama Kelas</th>
                        <th class="px-6 py-4 font-semibold">Jurusan</th>
                        <th class="px-6 py-4 font-semibold text-center">Hadir</th>
                        <th class="px-6 py-4 font-semibold text-center">Izin / Sakit</th>
                        <th class="px-6 py-4 font-semibold text-center">{{ $labelAlpa }}</th>
                        <th class="px-6 py-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse ($kelasList as $index => $kelas)
                        @php $detailUrl = route('admin.kelas.show', ['id' => $kelas->id_kelas, 'tanggal' => $filters['tanggal']]); @endphp
                        <tr class="hover:bg-gray-50 transition cursor-pointer" onclick="window.location='{{ $detailUrl }}'">
                            <td class="px-6 py-4">{{ $kelasList->firstItem() + $index }}</td>
                            <td class="px-6 py-4 font-bold text-gray-900">{{ $kelas->nama_kelas }}</td>
                            <td class="px-6 py-4 text-gray-600">{{ $kelas->nama_jurusan ?? '-' }}</td>
                            <td class="px-6 py-4 text-center font-medium text-[#097706]">{{ $kelas->hadir }}</td>
                            <td class="px-6 py-4 text-center font-medium text-orange-500">{{ $kelas->izin }}</td>
                            <td class="px-6 py-4 text-center font-medium text-[#DC2626]">{{ $kelas->alpa }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ $detailUrl }}" onclick="event.stopPropagation()"
                                   class="inline-block px-3 py-1.5 text-xs font-medium border border-gray-300 rounded bg-white text-gray-600 hover:bg-gray-100 transition">
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                @if ($adaFilter)
                                    <p class="font-medium text-gray-700">Tidak ada kelas yang cocok dengan filter</p>
                                    <p class="text-sm text-gray-500 mt-1">Ubah jurusan atau kata kunci pencarian.</p>
                                @else
                                    <p class="font-medium text-gray-700">Belum ada kelas tingkat {{ $filters['tingkat'] }}</p>
                                    <p class="text-sm text-gray-500 mt-1">Pilih tingkat lain, atau tambahkan kelas baru.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-gray-600 bg-gray-50">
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
                        <span class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-400 bg-gray-50 cursor-not-allowed">Sebelumnya</span>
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
                        <span class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-400 bg-gray-50 cursor-not-allowed">Selanjutnya</span>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Lihat Jurusan (Edit & Hapus) -->
<div id="modalLihatJurusan"
     class="fixed inset-0 z-50 {{ $bukaModalJurusan ? 'flex' : 'hidden' }} items-center justify-center p-4 bg-gray-900/40"
     role="dialog" aria-modal="true" aria-labelledby="judulModalLihatJurusan">
    <div class="w-full max-w-lg bg-white rounded-xl shadow-xl border border-gray-200 overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <div>
                <h2 id="judulModalLihatJurusan" class="text-lg font-semibold text-gray-900">Daftar Jurusan</h2>
                <p class="text-xs text-gray-500 mt-0.5">Total {{ $jurusanList->count() }} jurusan terdaftar</p>
            </div>
            <button type="button" data-tutup-jurusan
                    class="text-gray-400 hover:text-gray-700 text-2xl leading-none cursor-pointer" aria-label="Tutup">&times;</button>
        </div>

        <div class="p-6 max-h-[65vh] overflow-y-auto space-y-2.5">
            @forelse ($jurusanList as $jurusanItem)
                <div class="p-3 rounded-lg border border-gray-200 bg-gray-50/70">
                    <!-- Mode Tampil -->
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

                    <!-- Mode Edit -->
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
            <h2 id="judulModalKelas" class="text-lg font-semibold text-gray-900">Tambah Kelas</h2>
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

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="tingkat_kelas" class="block text-sm font-medium text-gray-700 mb-1">Tingkat</label>
                    <select id="tingkat_kelas" name="tingkat_kelas" required
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach ($tingkatList as $tingkat)
                            <option value="{{ $tingkat }}" @selected(old('tingkat_kelas', $filters['tingkat']) === $tingkat)>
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
        document.querySelectorAll('#filterForm .auto-submit').forEach(function (el) {
            el.addEventListener('change', function () {
                document.getElementById('filterForm').submit();
            });
        });

        const barisCari = document.getElementById('barisCari');
        document.getElementById('btnCari')?.addEventListener('click', function () {
            barisCari.classList.toggle('hidden');
            barisCari.classList.toggle('flex');
            if (!barisCari.classList.contains('hidden')) {
                document.getElementById('inputCari')?.focus();
            }
        });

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
            modal.querySelectorAll('[data-tutup-modal]').forEach(function (el) {
                el.addEventListener('click', tutup);
            });
            modal.addEventListener('click', function (e) {
                if (e.target === modal) tutup();
            });
        }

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
                const modalTambah = document.getElementById('modalTambahKelas');
                const modalJrs = document.getElementById('modalLihatJurusan');
                if (modalTambah) {
                    modalTambah.classList.add('hidden');
                    modalTambah.classList.remove('flex');
                }
                if (modalJrs) {
                    modalJrs.classList.add('hidden');
                    modalJrs.classList.remove('flex');
                }
            }
        });
    });
</script>
@endpush