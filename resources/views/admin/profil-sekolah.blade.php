@extends('layouts.app')

@section('title', 'Profil Sekolah - AbsensiRFID')

@section('content')
<div class="max-w-7xl mx-auto w-full">

    <!-- Header & Action Buttons -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Profil Sekolah</h1>
            <p class="text-sm text-gray-500 mt-0.5">Kelola identitas sekolah dan pantau ringkasan data akademik terhubung.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.dashboard') }}"
               class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 active:scale-95 shadow-sm transition">
                Kembali ke Dashboard
            </a>
            <button type="submit" form="formProfilSekolah"
                    class="px-4 py-2 bg-[#2563EB] text-white rounded-lg text-sm font-medium hover:bg-blue-700 active:scale-95 shadow-sm transition cursor-pointer">
                Simpan Perubahan
            </button>
        </div>
    </div>

    <!-- Notifikasi Sukses / Error -->
    @if (session('success'))
        <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm font-medium flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-green-700 hover:text-green-900 font-bold">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
            <p class="font-semibold mb-1">Periksa kembali inputan Anda:</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Ringkasan Statistik Sekolah (Sesuai Tabel Relasi di db_absensi_) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Siswa</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_siswa'] ?? 0 }}</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-blue-50 text-[#2563EB] flex items-center justify-center">
                    <i data-lucide="users" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Kelas</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_kelas'] ?? 0 }}</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="school" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Jurusan</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_jurusan'] ?? 0 }}</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-emerald-50 text-[#097706] flex items-center justify-center">
                    <i data-lucide="layers" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Kartu RFID Aktif</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['kartu_aktif'] ?? 0 }}</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="credit-card" class="w-5 h-5"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Konten Utama: Kartu Identitas & Form Edit -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Kolom Kiri: Kartu Ringkasan Identitas Sekolah -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-4 pb-5 border-b border-gray-100">
                    <div class="w-14 h-14 rounded-xl bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center shrink-0">
                        <i data-lucide="graduation-cap" class="w-7 h-7"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="inline-block px-2.5 py-0.5 text-[11px] font-semibold rounded-full bg-blue-50 text-[#2563EB] mb-1">
                            ID Sekolah: #{{ $sekolah->id_sekolah ?? '-' }}
                        </span>
                        <h2 id="previewNamaSekolah" class="text-lg font-bold text-gray-900 truncate">
                            {{ $sekolah->nama_sekolah ?? 'SMK Negeri 3 Metro' }}
                        </h2>
                        <p id="previewNpsn" class="text-xs text-gray-500 mt-0.5">
                            NPSN: {{ $sekolah->npsn ?? '-' }}
                        </p>
                    </div>
                </div>

                <div class="py-5 space-y-4 text-sm">
                    <div>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Alamat Sekolah</p>
                        <p id="previewAlamatSekolah" class="text-gray-700 leading-relaxed">
                            {{ $sekolah->alamat_sekolah ?? 'Alamat sekolah belum diatur.' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                <span>Total Guru Terdaftar</span>
                <span class="font-semibold text-gray-800">{{ $stats['total_guru'] ?? 0 }} Guru</span>
            </div>
        </div>

        <!-- Kolom Kanan: Form Perubahan Data Tabel `sekolah` -->
        <div class="lg:col-span-2 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Informasi Dasar Sekolah</h2>
            </div>

            <form id="formProfilSekolah" action="{{ route('admin.profil-sekolah.update') }}" method="POST" class="p-6 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="nama_sekolah" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Nama Sekolah <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="nama_sekolah"
                           name="nama_sekolah"
                           value="{{ old('nama_sekolah', $sekolah->nama_sekolah ?? '') }}"
                           placeholder="Contoh: SMK Negeri 3 Metro"
                           class="w-full px-3.5 py-2.5 text-sm text-gray-800 bg-gray-50 border border-gray-300 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB] transition"
                           required>
                    @error('nama_sekolah')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="npsn" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        NPSN <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="npsn"
                           name="npsn"
                           maxlength="20"
                           value="{{ old('npsn', $sekolah->npsn ?? '') }}"
                           placeholder="Masukkan nomor NPSN (maks. 20 karakter)"
                           class="w-full px-3.5 py-2.5 text-sm text-gray-800 bg-gray-50 border border-gray-300 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB] transition"
                           required>
                    @error('npsn')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="alamat_sekolah" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Alamat Sekolah
                    </label>
                    <textarea id="alamat_sekolah"
                              name="alamat_sekolah"
                              rows="4"
                              placeholder="Masukkan alamat lengkap sekolah..."
                              class="w-full px-3.5 py-2.5 text-sm text-gray-800 bg-gray-50 border border-gray-300 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB] transition">{{ old('alamat_sekolah', $sekolah->alamat_sekolah ?? '') }}</textarea>
                    @error('alamat_sekolah')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-3">
                    <button type="reset"
                            class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 active:scale-95 transition cursor-pointer">
                        Reset
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-[#2563EB] text-white rounded-lg text-sm font-medium hover:bg-blue-700 active:scale-95 shadow-sm transition cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const inputNama = document.getElementById('nama_sekolah');
        const inputNpsn = document.getElementById('npsn');
        const inputAlamat = document.getElementById('alamat_sekolah');

        const previewNama = document.getElementById('previewNamaSekolah');
        const previewNpsn = document.getElementById('previewNpsn');
        const previewAlamat = document.getElementById('previewAlamatSekolah');

        if (inputNama && previewNama) {
            inputNama.addEventListener('input', function () {
                previewNama.textContent = this.value.trim() || 'SMK Negeri 3 Metro';
            });
        }

        if (inputNpsn && previewNpsn) {
            inputNpsn.addEventListener('input', function () {
                previewNpsn.textContent = 'NPSN: ' + (this.value.trim() || '-');
            });
        }

        if (inputAlamat && previewAlamat) {
            inputAlamat.addEventListener('input', function () {
                previewAlamat.textContent = this.value.trim() || 'Alamat sekolah belum diatur.';
            });
        }
    });
</script>
@endpush