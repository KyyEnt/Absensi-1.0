@extends('layouts.app_admin')

@section('title', 'Edit Paket')

@section('content')
    <div class="max-w-xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-800">Edit Paket</h1>
                <p class="text-sm text-gray-500">Perubahan batas siswa dan harga berlaku untuk semua sekolah yang memakai
                    paket ini.</p>
            </div>
            <a href="{{ route('superadmin.langganan') }}"
                class="px-4 py-2 bg-white border border-gray-300 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 shrink-0">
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

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <form action="{{ route('superadmin.paket.update', $paket->id_paket) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="nama_paket" class="block text-sm font-medium text-gray-700 mb-1">Nama Paket</label>
                    <input type="text" id="nama_paket" name="nama_paket" required
                        value="{{ old('nama_paket', $paket->nama_paket) }}"
                        class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>

                <div>
                    <label for="batas_siswa" class="block text-sm font-medium text-gray-700 mb-1">
                        Batas Siswa <span class="text-gray-400 font-normal">(kosongkan jika tanpa batas)</span>
                    </label>
                    <input type="number" id="batas_siswa" name="batas_siswa" min="1"
                        value="{{ old('batas_siswa', $paket->batas_siswa) }}"
                        class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>

                <div>
                    <label for="periode" class="block text-sm font-medium text-gray-700 mb-1">Periode Langganan</label>
                    <select id="periode" name="periode" required
                        class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm bg-white focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                        <option value="bulanan" @selected(old('periode', $paket->periode) === 'bulanan')>Bulanan</option>
                        <option value="tahunan" @selected(old('periode', $paket->periode) === 'tahunan')>Tahunan</option>
                    </select>
                </div>

                <div>
                    <label for="harga" class="block text-sm font-medium text-gray-700 mb-1">
                        Harga <span class="text-gray-400 font-normal">(Rp, isi 0 untuk gratis)</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-gray-500">Rp</span>
                        <input type="number" id="harga" name="harga" min="0" required
                            value="{{ old('harga', $paket->harga) }}"
                            class="w-full pl-10 pr-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                    </div>
                </div>

                <div class="pt-2 flex justify-end gap-3">
                    <a href="{{ route('superadmin.langganan') }}"
                        class="px-4 py-2 bg-white border border-gray-300 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-medium transition flex items-center gap-2">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
