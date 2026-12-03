@extends('layouts.app_admin')

@section('title', 'Edit Admin Sekolah')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Edit Admin Sekolah</h1>
            <p class="text-sm text-gray-500">Ubah data akun admin dan sekolahnya.</p>
        </div>
        <a href="{{ route('superadmin.admin-sekolah') }}"
           class="px-4 py-2 bg-white border border-gray-300 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50">
            Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('superadmin.admin-sekolah.update', $admin->id) }}" method="POST"
          class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">
        @csrf
        @method('PUT')

        {{-- Data Sekolah --}}
        <div class="space-y-4">
            <h2 class="text-sm font-semibold text-gray-800 flex items-center gap-2">
                <i data-lucide="school" class="w-4 h-4 text-[#2563EB]"></i> Data Sekolah
            </h2>

            <div>
                <label for="nama_sekolah" class="block text-sm font-medium text-gray-700 mb-1">Nama Sekolah</label>
                <input type="text" id="nama_sekolah" name="nama_sekolah" required
                       value="{{ old('nama_sekolah', $admin->sekolah->nama_sekolah ?? '') }}"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
            </div>

            <div>
                <label for="npsn" class="block text-sm font-medium text-gray-700 mb-1">NPSN</label>
                <input type="text" id="npsn" name="npsn"
                       value="{{ old('npsn', $admin->sekolah->npsn ?? '') }}"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
            </div>

            <div>
                <label for="alamat_sekolah" class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                <textarea id="alamat_sekolah" name="alamat_sekolah" rows="3"
                          class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">{{ old('alamat_sekolah', $admin->sekolah->alamat_sekolah ?? '') }}</textarea>
            </div>
        </div>

        {{-- Akun Admin --}}
        <div class="space-y-4 border-t border-gray-100 pt-6">
            <h2 class="text-sm font-semibold text-gray-800 flex items-center gap-2">
                <i data-lucide="user" class="w-4 h-4 text-[#2563EB]"></i> Akun Admin
            </h2>

            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama Admin</label>
                <input type="text" id="name" name="name" required
                       value="{{ old('name', $admin->name) }}"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" id="email" name="email" required
                       value="{{ old('email', $admin->email) }}"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                    Password Baru <span class="text-gray-400 font-normal">(kosongkan jika tidak diganti)</span>
                </label>
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password Baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password"
                       class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
            </div>
        </div>

        <div class="border-t border-gray-100 pt-6 flex justify-end gap-3">
            <a href="{{ route('superadmin.admin-sekolah') }}"
               class="px-4 py-2 bg-white border border-gray-300 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50">
                Batal
            </a>
            <button type="submit"
                    class="px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-medium transition flex items-center gap-2">
                <i data-lucide="save" class="w-4 h-4"></i>
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection