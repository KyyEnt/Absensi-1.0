@extends('layouts.app_admin')

@section('title', 'Manajemen Sekolah')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Manajemen Sekolah</h1>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm flex flex-col min-h-[500px]">
        <!-- Toolbar -->
        <div class="p-4 border-b border-gray-200 bg-gray-50 flex gap-3 flex-wrap items-center justify-between">
            <div class="flex-1 min-w-[300px]">
                <input type="text" placeholder="cari nama sekolah" class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>
            <div class="flex gap-3">
                <select class="px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB] min-w-[120px]">
                    <option value="">status</option>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
                <button type="button" class="px-5 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                    tambah
                </button>
            </div>
        </div>

        <!-- Tabel -->
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left text-sm">
                <thead class="border-b-2 border-gray-800 text-gray-700">
                    <tr>
                        <th class="px-6 py-3 font-semibold whitespace-nowrap">nama sekolah</th>
                        <th class="px-6 py-3 font-semibold whitespace-nowrap">alamat</th>
                        <th class="px-6 py-3 font-semibold whitespace-nowrap">kontak</th>
                        <th class="px-6 py-3 font-semibold text-center whitespace-nowrap">siswa</th>
                        <th class="px-6 py-3 font-semibold whitespace-nowrap">status</th>
                        <th class="px-6 py-3 font-semibold text-center whitespace-nowrap">aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 font-medium text-gray-900">SMA Negeri 1 Metro</td>
                        <td class="px-6 py-4 text-gray-600">Jl. AH Nasution No. 222</td>
                        <td class="px-6 py-4 text-gray-600">0812-3456-7890</td>
                        <td class="px-6 py-4 text-center text-gray-600">850</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-[#16434A]/10 text-[#16434A] border border-[#16434A]/20">Aktif</span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button type="button" class="text-xs uppercase font-medium text-gray-600 hover:text-gray-900">Detail</button>
                                <span class="text-gray-300">.</span>
                                <button type="button" class="text-xs uppercase font-medium text-gray-600 hover:text-gray-900">Aksi</button>
                            </div>
                        </td>
                    </tr>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 font-medium text-gray-900">SMK Negeri 3 Metro</td>
                        <td class="px-6 py-4 text-gray-600">Jl. Budi Utomo Mulyojati</td>
                        <td class="px-6 py-4 text-gray-600">0821-9876-5432</td>
                        <td class="px-6 py-4 text-center text-gray-600">1200</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-[#16434A]/10 text-[#16434A] border border-[#16434A]/20">Aktif</span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button type="button" class="text-xs uppercase font-medium text-gray-600 hover:text-gray-900">Detail</button>
                                <span class="text-gray-300">.</span>
                                <button type="button" class="text-xs uppercase font-medium text-gray-600 hover:text-gray-900">Aksi</button>
                            </div>
                        </td>
                    </tr>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 font-medium text-gray-900">SMA BPK Penabur</td>
                        <td class="px-6 py-4 text-gray-600">Jl. Jend. Sudirman</td>
                        <td class="px-6 py-4 text-gray-600">0852-1122-3344</td>
                        <td class="px-6 py-4 text-center text-gray-600">450</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500 border border-gray-200">Nonaktif</span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button type="button" class="text-xs uppercase font-medium text-gray-600 hover:text-gray-900">Detail</button>
                                <span class="text-gray-300">.</span>
                                <button type="button" class="text-xs uppercase font-medium text-gray-600 hover:text-gray-900">Aksi</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-gray-200 flex justify-end">
            <div class="flex items-center gap-1.5">
                <button type="button" class="px-3 py-1 border border-gray-300 rounded-md text-sm text-gray-700 bg-white hover:bg-gray-50">
                    previous
                </button>
                <button type="button" class="w-8 py-1 border border-gray-400 bg-gray-100 text-gray-800 rounded-md text-sm font-medium text-center">
                    1
                </button>
                <button type="button" class="px-3 py-1 border border-gray-300 rounded-md text-sm text-gray-700 bg-white hover:bg-gray-50">
                    next
                </button>
            </div>
        </div>
    </div>
@endsection