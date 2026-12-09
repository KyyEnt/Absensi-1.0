
@extends('layouts.app')

@section('title', 'Edit Kartu RFID')

@section('content')
    <div class="max-w-2xl mx-auto">

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">

            <h1 class="text-2xl font-semibold mb-2">
                Edit Kartu RFID
            </h1>

            <p class="text-sm text-gray-500 mb-6">
                Ubah kode RFID yang terpasang pada siswa.
            </p>

            @if ($errors->any())
                <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('admin.kartu.update', $siswa->id_siswa) }}"
                  method="POST"
                  class="space-y-5">

                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Nama Siswa
                    </label>

                    <input type="text"
                           value="{{ $siswa->nama_siswa }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100"
                           readonly>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        NIS
                    </label>

                    <input type="text"
                           value="{{ $siswa->nis }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100"
                           readonly>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Kode UID RFID
                    </label>

                    <input type="text"
                           name="rfid_code"
                           value="{{ old('rfid_code', $siswa->rfid_code) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none"
                           required
                           autofocus>

                    <p class="text-xs text-gray-500 mt-1">
                        Tempelkan kartu RFID baru atau masukkan kode UID.
                    </p>
                </div>

                <div class="flex gap-3 pt-4 border-t border-gray-100">

                    <button type="submit"
                            class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-medium hover:bg-blue-700">
                        Simpan Perubahan
                    </button>

                    <a href="{{ route('admin.kartu-rfid') }}"
                       class="flex-1 text-center bg-gray-100 border border-gray-300 text-gray-700 py-2 rounded-lg font-medium hover:bg-gray-200">
                        Batal
                    </a>

                </div>

            </form>

        </div>

    </div>
@endsection
