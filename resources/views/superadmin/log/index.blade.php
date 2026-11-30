@extends('layouts.app_admin')

@section('title', 'Log Sistem')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Log Sistem</h1>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm flex flex-col min-h-[500px]">
        <!-- Toolbar Log -->
        <div class="p-4 border-b border-gray-200 bg-gray-50 flex gap-3 flex-wrap items-center">
            <div class="flex-1 min-w-[240px]">
                <input type="text" placeholder="Cari log..." class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>
            
            <select class="px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB] min-w-[120px]">
                <option value="">Jenis Log</option>
            </select>
            
            <select class="px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB] min-w-[120px]">
                <option value="">Semua Sekolah</option>
            </select>
            
            <input type="date" class="px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
        </div> 

        <!-- Tabel Log -->
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-3 font-semibold whitespace-nowrap">Waktu</th>
                        <th class="px-6 py-3 font-semibold whitespace-nowrap">Jenis</th>
                        <th class="px-6 py-3 font-semibold whitespace-nowrap">Pengguna/Perangkat</th>
                        <th class="px-6 py-3 font-semibold whitespace-nowrap">Sekolah</th>
                        <th class="px-6 py-3 font-semibold whitespace-nowrap">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 text-gray-500 font-mono text-xs">2026-11-13 07:15</td>
                        <td class="px-6 py-4 font-medium text-gray-900">Tap Masuk</td>
                        <td class="px-6 py-4 text-gray-700">Perangkat Gerbang Utama</td>
                        <td class="px-6 py-4 text-gray-600">SMK Negeri 3 Metro</td>
                        <td class="px-6 py-4 text-gray-600">24101001 (Berhasil)</td>
                    </tr>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 text-gray-500 font-mono text-xs">2026-11-13 08:30</td>
                        <td class="px-6 py-4 font-medium text-gray-900">Login</td>
                        <td class="px-6 py-4 text-gray-700">Admin Utama</td>
                        <td class="px-6 py-4 text-gray-600 text-center">-</td>
                        <td class="px-6 py-4 text-gray-600">Login berhasil dari 192.168.1.5</td>
                    </tr>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 text-gray-500 font-mono text-xs">2026-11-12 15:45</td>
                        <td class="px-6 py-4 font-medium text-gray-900">Update Data</td>
                        <td class="px-6 py-4 text-gray-700">Admin SMAN 1</td>
                        <td class="px-6 py-4 text-gray-600">SMA Negeri 1 Metro</td>
                        <td class="px-6 py-4 text-gray-600">Mengubah status siswa 23102014</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Log -->
        <div class="p-4 border-t border-gray-200 flex items-center justify-between text-sm text-gray-600">
            <div>
                Menampilkan 1–3 dari 150 log
            </div>
            <div class="flex items-center gap-1">
                <button type="button" class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-400 bg-gray-50 cursor-not-allowed">Sebelumnya</button>
                <button type="button" class="px-3 py-1.5 border border-[#2563EB] bg-[#2563EB] text-white rounded-md font-medium">1</button>
                <button type="button" class="px-3 py-1.5 border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 rounded-md">2</button>
                <button type="button" class="px-3 py-1.5 border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 rounded-md">Selanjutnya</button>
            </div>
        </div>
    </div>
@endsection