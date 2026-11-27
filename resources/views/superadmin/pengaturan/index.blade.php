@extends('layouts.app_admin')

@section('title', 'Pengaturan')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Pengaturan</h1>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
        <!-- Card Profil Super Admin -->
        <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800 mb-5 pb-3 border-b border-gray-100">Profil Super Admin</h2>
            
            <div class="mb-4">
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">Nama</label>
                <input type="text" value="Admin Utama" class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>
            
            <div class="mb-6">
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">Email</label>
                <input type="email" value="admin@sekolah.com" class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <button type="button" class="px-5 py-2 bg-gray-100 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition">
                Ganti Password
            </button>
        </div>

        <!-- Card Pengaturan Umum -->
        <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800 mb-5 pb-3 border-b border-gray-100">Pengaturan Umum</h2>
            
            <div class="mb-4">
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">Nama Aplikasi</label>
                <input type="text" value="AbsensiRFID" class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>
            
            <div class="mb-6">
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">Email Notifikasi</label>
                <input type="email" value="no-reply@sekolah.com" class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <button type="button" class="px-5 py-2 bg-[#2563EB] text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                Simpan Perubahan
            </button>
        </div>
    </div>
@endsection