@extends('layouts.app_admin')

@section('title', 'Dashboard - Manajemen Sekolah')

@section('content')
    <!-- Header Halaman -->
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Dashboard</h1>
    </div>

    <!-- Top Section: 4 Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
        <!-- Card 1: Total Sekolah -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm flex flex-col justify-center transition hover:shadow-md">
            <p class="text-sm text-gray-500 font-medium mb-1">Total Sekolah</p>
            <p class="text-3xl font-bold text-gray-900">45</p>
        </div>

        <!-- Card 2: Sekolah Aktif -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm flex flex-col justify-center transition hover:shadow-md">
            <p class="text-sm text-gray-500 font-medium mb-1">Sekolah aktif</p>
            <p class="text-3xl font-bold text-[#097706]">42</p>
        </div>

        <!-- Card 3: Total Siswa -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm flex flex-col justify-center transition hover:shadow-md">
            <p class="text-sm text-gray-500 font-medium mb-1">Total Siswa</p>
            <p class="text-3xl font-bold text-[#2563EB]">12.540</p>
        </div>

        <!-- Card 4: Total Perangkat -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm flex flex-col justify-center transition hover:shadow-md">
            <p class="text-sm text-gray-500 font-medium mb-1">Total Perangkat</p>
            <p class="text-3xl font-bold text-gray-900">128</p>
        </div>
    </div>

    <!-- Bottom Section: Grafik & Peringatan -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Area Grafik -->
        <div class="lg:col-span-2 bg-white border border-gray-200 rounded-xl p-6 shadow-sm min-h-[350px] flex flex-col">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-3 border-b border-gray-100">Grafik total siswa (per sekolah/ per bulan)</h2>
            
            <!-- Placeholder Visualisasi Grafik -->
            <div class="flex-1 border-2 border-dashed border-gray-200 rounded-lg bg-gray-50 flex items-center justify-center">
                <div class="text-center text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto mb-2 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                    </svg>
                    <span class="font-medium text-sm">[ Area Render Chart.js / ApexCharts ]</span>
                </div>
            </div>
        </div>

        <!-- Area Peringatan -->
        <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-3 border-b border-gray-100">Peringatan</h2>
            
            <ul class="space-y-4">
                <li class="flex justify-between items-center text-sm">
                    <span class="text-gray-600">Perangkat offline :</span>
                    <span class="font-bold text-[#DC2626] bg-red-50 border border-red-200 px-2.5 py-0.5 rounded-md min-w-[32px] text-center">3</span>
                </li>
                <li class="flex justify-between items-center text-sm">
                    <span class="text-gray-600">Langganan hampir habis :</span>
                    <span class="font-bold text-orange-600 bg-orange-50 border border-orange-200 px-2.5 py-0.5 rounded-md min-w-[32px] text-center">2</span>
                </li>
                <li class="flex justify-between items-center text-sm">
                    <span class="text-gray-600">Sekolah belum ada aktifitas :</span>
                    <span class="font-bold text-gray-700 bg-gray-100 border border-gray-300 px-2.5 py-0.5 rounded-md min-w-[32px] text-center">5</span>
                </li>
            </ul>
        </div>
        
    </div>
@endsection