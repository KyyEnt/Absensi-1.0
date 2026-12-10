@extends('layouts.app')

@section('title', 'Kartu RFID - AbsensiRFID')

@section('content')
    <h1 class="text-2xl font-semibold mb-6">Kartu RFID</h1>

    <div class="grid grid-cols-3 gap-6 mb-6">
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
            <p class="text-sm text-gray-500 font-medium">Kartu Aktif</p>
            <p class="text-3xl font-bold mt-2">{{ $kartuAktif }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
            <p class="text-sm text-gray-500 font-medium">Belum Dipasangkan</p>
            <p class="text-3xl font-bold mt-2">{{ $belumDipasang }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
            <p class="text-sm text-gray-500 font-medium">Diblokir / Hilang</p>
            <p class="text-3xl font-bold mt-2">{{ $kartuHilang }}</p>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">
        <div class="flex-1 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">

            <div class="p-4 border-b border-gray-200 bg-gray-50 flex gap-4">
                <form method="GET" action="{{ route('admin.kartu-rfid') }}" class="w-full flex flex-wrap gap-4">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari kode kartu / NIS / nama siswa..."
                        class="flex-1 min-w-[200px] px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#2563EB]">

                    <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg bg-white">
                        <option value="">Status: Semua</option>
                        <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif / Terpasang
                        </option>
                        <option value="belum_dipasang" {{ request('status') === 'belum_dipasang' ? 'selected' : '' }}>Belum
                            Dipasangkan</option>
                        <option value="hilang" {{ request('status') === 'hilang' ? 'selected' : '' }}>Hilang / Diblokir
                        </option>
                    </select>

                    <button type="submit"
                        class="px-4 py-2 bg-gray-100 border border-gray-300 rounded-lg hover:bg-gray-200">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 font-medium text-gray-500">Kode Kartu</th>
                            <th class="px-6 py-3 font-medium text-gray-500">Siswa</th>
                            <th class="px-6 py-3 font-medium text-gray-500">Kelas</th>
                            <th class="px-6 py-3 font-medium text-gray-500">Status</th>
                            <th class="px-6 py-3 font-medium text-gray-500 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($rowsList as $row)
                            @php
                                $kodeKartu = $modeHilang ? $row->rfid_code ?? '-' : ($row->rfid_code ?: '-');
                                $namaSiswa = $modeHilang
                                    ? $row->nama_siswa ?? 'Belum dipasangkan ke siswa'
                                    : $row->nama_siswa ?? '-';
                                $namaKelas = $modeHilang
                                    ? $row->nama_kelas ?? '-'
                                    : $row->anggotaKelas->kelas->nama_kelas ?? 'Belum ada kelas';
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 font-mono">{{ $kodeKartu }}</td>
                                <td
                                    class="px-6 py-4 font-medium {{ $modeHilang && empty($row->nama_siswa) ? 'text-gray-400 italic' : 'text-gray-900' }}">
                                    {{ $namaSiswa }}
                                </td>
                                <td class="px-6 py-4">{{ $namaKelas }}</td>
                                <td class="px-6 py-4">
                                    @if ($modeHilang)
                                        <span class="text-[#DC2626] font-medium flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full bg-[#DC2626]"></span> Hilang / Diblokir
                                        </span>
                                    @elseif(!empty($row->rfid_code))
                                        <span class="text-[#097706] font-medium flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full bg-[#097706]"></span> Aktif
                                        </span>
                                    @else
                                        <span class="text-yellow-600 font-medium flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full bg-yellow-500"></span> Belum Dipasangkan
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-center gap-2">
                                        @if (!$modeHilang && !empty($row->rfid_code))
                                            <a href="{{ route('admin.kartu.edit', $row->id_siswa) }}"
                                                class="btn-edit-kelas px-3 py-1.5 text-xs font-medium border border-blue-200 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 transition cursor-pointer">
                                                Edit
                                            </a>

                                            

                                            <form action="{{ route('admin.kartu.hapus', $row->id_siswa) }}" method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus kartu RFID?')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                    class="px-3 py-1.5 text-xs font-medium border border-red-200 rounded-lg bg-white text-red-600 hover:bg-red-50 transition cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">Tidak ada data kartu / siswa
                                    yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-gray-200">
                {{ $rowsList->links() }}
            </div>
        </div>

        <div class="w-full lg:w-1/3">
            <div class="bg-white p-6 border border-gray-200 rounded-xl shadow-sm sticky top-8">
                <h3 class="text-lg font-semibold mb-4">Form Input Data Kartu Siswa</h3>

                @if (session('success'))
                    <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg text-sm">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm">
                        {{ session('error') }}
                    </div>
                @endif


                @if ($errors->any())
                    <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.kartu.simpan') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Siswa</label>
                        <select name="id_siswa"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#2563EB]"
                            required>
                            <option value="">-- Pilih Siswa --</option>
                            @foreach ($calonSiswaList as $s)
                                <option value="{{ $s->id_siswa }}"
                                    {{ old('id_siswa') == $s->id_siswa ? 'selected' : '' }}>
                                    {{ $s->nama_siswa }} ({{ $s->nis }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tap/Scan Kartu (Kode UID)</label>
                        <input type="text" name="rfid_code" list="daftarRfidTersedia" value="{{ old('rfid_code') }}"
                            placeholder="Tempelkan kartu atau pilih kode..."
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg font-mono focus:outline-none focus:ring-2 focus:ring-[#2563EB]"
                            required autofocus>
                        @if (isset($kartuTersedia) && $kartuTersedia->isNotEmpty())
                            <datalist id="daftarRfidTersedia">
                                @foreach ($kartuTersedia as $kode)
                                    <option value="{{ $kode }}">
                                @endforeach
                            </datalist>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex gap-2">
                        <button type="submit"
                            class="flex-1 bg-[#2563EB] text-white py-2 rounded-lg font-medium hover:bg-blue-700 transition">Simpan</button>
                        <button type="reset"
                            class="flex-1 bg-white border border-gray-300 text-gray-700 py-2 rounded-lg font-medium hover:bg-gray-50 transition">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
