@extends('layouts.app')

@section('title', 'Data Siswa - Absensi Sekolah')

@section('content')
    <!-- 3. Area Konten Utama: Judul & Breadcrumb -->
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900 mb-1">Data Siswa</h1>
        <p class="text-sm text-gray-500 mb-1">Dashboard / Siswa</p>
        <p class="text-sm text-gray-600">Kelola data siswa yang terdaftar di sekolah</p>
    </div>

    <!-- Contoh Notifikasi Sukses -->
    @if(session('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm flex items-center justify-between" id="staticAlert">
            <span>{{ session('success') }}</span>
            <button onclick="document.getElementById('staticAlert').classList.add('hidden')" class="text-green-700 hover:text-green-900 font-bold">&times;</button>
        </div>
    @else
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm flex items-center justify-between hidden" id="staticAlert">
            <span>Data siswa berhasil ditambahkan!</span>
            <button onclick="document.getElementById('staticAlert').classList.add('hidden')" class="text-green-700 hover:text-green-900 font-bold">&times;</button>
        </div>
    @endif

    <!-- Container Utama Card -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
        
        <!-- 4. Bagian Pencarian dan Filter -->
        <div class="p-4 border-b border-gray-200 bg-gray-50 flex gap-4 flex-wrap items-center justify-between">
            <form action="{{ url()->current() }}" method="GET" class="w-full flex gap-4 flex-wrap items-center flex-1">
                
                <!-- Kolom Pencarian -->
                <div class="flex-1 min-w-[240px]">
                    <input type="text" name="search" value="{{ $search ?? request('search') }}" placeholder="Cari nama siswa atau NIS..." class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                </div>

                <!-- Dropdown Filter Kelas -->
                <div>
                    <select name="kelas" class="px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        <option value="">Semua Kelas</option>
                        @if(isset($daftarKelas) && $daftarKelas->isNotEmpty())
                            @foreach($daftarKelas as $namaKelas)
                                <option value="{{ $namaKelas }}" {{ ($kelas ?? request('kelas')) == $namaKelas ? 'selected' : '' }}>{{ $namaKelas }}</option>
                            @endforeach
                        @else
                            <option value="10-A" {{ ($kelas ?? request('kelas')) == '10-A' ? 'selected' : '' }}>10-A</option>
                            <option value="11-B" {{ ($kelas ?? request('kelas')) == '11-B' ? 'selected' : '' }}>11-B</option>
                            <option value="12-C" {{ ($kelas ?? request('kelas')) == '12-C' ? 'selected' : '' }}>12-C</option>
                        @endif
                    </select>
                </div>

                <!-- Dropdown Filter Status -->
                <div>
                    <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        <option value="">Semua Status</option>
                        <option value="Aktif" {{ ($status ?? request('status')) == 'Aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="Nonaktif" {{ ($status ?? request('status')) == 'Nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <!-- Tombol Submit Filter -->
                <button type="submit" class="px-4 py-2 bg-gray-100 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition">Filter</button>
            </form>

            <!-- Tombol Tambah Siswa -->
            <div class="mt-4 w-full md:w-auto md:mt-0">
                <a href="{{ route('admin.siswa.create') }}" class="px-4 py-2 bg-[#2563EB] text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition flex items-center justify-center gap-2 whitespace-nowrap">
                    + Tambah Siswa
                </a>
            </div>
        </div>

        <!-- 5. Tabel Data Siswa -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 font-medium text-gray-500 whitespace-nowrap">No</th>
                        <th class="px-6 py-3 font-medium text-gray-500 whitespace-nowrap">NIS</th>
                        <th class="px-6 py-3 font-medium text-gray-500 whitespace-nowrap">NISN</th>
                        <th class="px-6 py-3 font-medium text-gray-500 whitespace-nowrap">Nama Siswa</th>
                        <th class="px-6 py-3 font-medium text-gray-500 whitespace-nowrap">Jenis Kelamin</th>
                        <th class="px-6 py-3 font-medium text-gray-500 whitespace-nowrap">Kelas</th>
                        <th class="px-6 py-3 font-medium text-gray-500 whitespace-nowrap">Status</th>
                        <th class="px-6 py-3 font-medium text-gray-500 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($siswa as $index => $item)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-gray-600">{{ $siswa->firstItem() + $index }}</td>
                            <td class="px-6 py-4 font-mono text-gray-700">{{ $item->nis }}</td>
                            <td class="px-6 py-4 font-mono text-gray-700">{{ $item->nisn ?? '-' }}</td>
                            <td class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">{{ $item->nama_siswa }}</td>
                            <td class="px-6 py-4 text-gray-600">{{ $item->jenis_kelamin }}</td>
                            <td class="px-6 py-4 text-gray-600 whitespace-nowrap">{{ $item->nama_kelas ?? '-' }}</td>
                            <td class="px-6 py-4">
                                @if(strtolower($item->status_siswa ?? '') === 'aktif')
                                    <span class="inline-flex text-[#097706] font-medium items-center gap-1.5 text-xs">
                                        <span class="w-2 h-2 rounded-full bg-[#097706]"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex text-[#DC2626] font-medium items-center gap-1.5 text-xs">
                                        <span class="w-2 h-2 rounded-full bg-[#DC2626]"></span> {{ $item->status_siswa ?? 'Nonaktif' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('admin.siswa.show', $item->id_siswa) }}" class="px-2.5 py-1 text-xs border border-gray-300 bg-white text-gray-700 rounded hover:bg-gray-50 transition">Detail</a>
                                    <a href="{{ route('admin.siswa.edit', $item->id_siswa) }}" class="px-2.5 py-1 text-xs border border-gray-300 bg-white text-gray-700 rounded hover:bg-gray-50 transition">Edit</a>
                                    <form action="{{ route('admin.siswa.destroy', $item->id_siswa) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus data siswa ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 text-xs border border-red-300 bg-white text-red-600 rounded hover:bg-red-50 transition">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                                Tidak ada data siswa yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 6. Bagian Bawah Tabel (Pagination & Info) -->
        <div class="p-4 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-gray-600">
            <div>
                @if($siswa->total() > 0)
                    Menampilkan {{ $siswa->firstItem() }}–{{ $siswa->lastItem() }} dari {{ $siswa->total() }} data siswa
                @else
                    Menampilkan 0 dari 0 data siswa
                @endif
            </div>
            
            <!-- Paginasi dengan Gaya UI Sama -->
            @if($siswa->hasPages())
                <div class="flex items-center gap-1">
                    {{-- Tombol Sebelumnya --}}
                    @if($siswa->onFirstPage())
                        <button type="button" disabled class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-400 bg-gray-50 cursor-not-allowed">
                            Sebelumnya
                        </button>
                    @else
                        <a href="{{ $siswa->previousPageUrl() }}" class="px-3 py-1.5 border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 rounded-md">
                            Sebelumnya
                        </a>
                    @endif

                    {{-- Nomor Halaman --}}
                    @for($page = 1; $page <= $siswa->lastPage(); $page++)
                        @if($page == $siswa->currentPage())
                            <button type="button" class="px-3 py-1.5 border border-[#2563EB] bg-[#2563EB] text-white rounded-md font-medium">
                                {{ $page }}
                            </button>
                        @elseif($page == 1 || $page == $siswa->lastPage() || abs($page - $siswa->currentPage()) <= 1)
                            <a href="{{ $siswa->url($page) }}" class="px-3 py-1.5 border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 rounded-md">
                                {{ $page }}
                            </a>
                        @elseif($page == 2 || $page == $siswa->lastPage() - 1)
                            <span class="px-2 text-gray-400">...</span>
                        @endif
                    @endfor

                    {{-- Tombol Selanjutnya --}}
                    @if($siswa->hasMorePages())
                        <a href="{{ $siswa->nextPageUrl() }}" class="px-3 py-1.5 border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 rounded-md">
                            Selanjutnya
                        </a>
                    @else
                        <button type="button" disabled class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-400 bg-gray-50 cursor-not-allowed">
                            Selanjutnya
                        </button>
                    @endif
                </div>
            @endif
        </div>

    </div>
@endsection