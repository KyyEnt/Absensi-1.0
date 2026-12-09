@extends('layouts.app')

@section('title', 'Laporan Kehadiran - AbsensiRFID')

@section('content')
@php
    $queryEkspor = array_filter([
        'tanggal_mulai'   => $filters['tanggal_mulai'],
        'tanggal_selesai' => $filters['tanggal_selesai'],
        'id_jurusan'      => $filters['id_jurusan'],
        'id_kelas'        => $filters['id_kelas'],
        'search'          => $filters['search'],
    ]);
    $todayStr = \Carbon\Carbon::today()->toDateString();
    $sevenDaysAgoStr = \Carbon\Carbon::today()->subDays(6)->toDateString();
    $monthStartStr = \Carbon\Carbon::today()->startOfMonth()->toDateString();
@endphp

<div class="max-w-7xl mx-auto w-full space-y-6 pb-8">

    <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4 pb-3 border-b border-gray-200">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Laporan Kehadiran</h1>
            <p class="text-sm text-gray-500 mt-1">Rekap kehadiran, izin/sakit, dan alfa siswa berdasarkan rentang tanggal.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-block text-xs font-medium px-3 py-2 rounded-lg bg-white border border-gray-200 text-gray-700 shadow-sm">
                Periode: <strong>{{ $periodeTampil }}</strong>
            </span>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.laporan.index') }}" id="formFilterLaporan"
          class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="tanggalMulai" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                    Dari Tanggal
                </label>
                <input type="date"
                       id="tanggalMulai"
                       name="tanggal_mulai"
                       value="{{ $filters['tanggal_mulai'] }}"
                       max="{{ $filters['tanggal_selesai'] }}"
                       class="auto-submit w-full px-3.5 py-2 bg-gray-50 focus:bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <div>
                <label for="tanggalSelesai" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                    Sampai Tanggal
                </label>
                <input type="date"
                       id="tanggalSelesai"
                       name="tanggal_selesai"
                       value="{{ $filters['tanggal_selesai'] }}"
                       min="{{ $filters['tanggal_mulai'] }}"
                       class="auto-submit w-full px-3.5 py-2 bg-gray-50 focus:bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <div>
                <label for="filterJurusan" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                    1. Jurusan
                </label>
                <select id="filterJurusan"
                        name="id_jurusan"
                        class="w-full px-3.5 py-2 bg-gray-50 focus:bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    <option value="">Semua Jurusan</option>
                    @foreach ($jurusanList as $jurusan)
                        <option value="{{ $jurusan->id_jurusan }}" {{ (string) $filters['id_jurusan'] === (string) $jurusan->id_jurusan ? 'selected' : '' }}>
                            {{ $jurusan->nama_jurusan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filterKelas" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                    2. Kelas
                </label>
                <select id="filterKelas"
                        name="id_kelas"
                        class="auto-submit w-full px-3.5 py-2 bg-gray-50 focus:bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    <option value="">{{ $filters['id_jurusan'] ? 'Semua Kelas di Jurusan Ini' : 'Semua Kelas' }}</option>
                    @foreach ($kelasList as $kelas)
                        <option value="{{ $kelas->id_kelas }}" {{ (string) $filters['id_kelas'] === (string) $kelas->id_kelas ? 'selected' : '' }}>
                            {{ $kelas->nama_kelas }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="pt-3 border-t border-gray-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs text-gray-400">Pintasan:</span>
                <button type="button" data-rentang="{{ $todayStr }}|{{ $todayStr }}"
                        class="btn-rentang px-2.5 py-1 text-xs font-medium rounded-md bg-gray-100 hover:bg-blue-50 text-gray-700 hover:text-blue-700 transition cursor-pointer">
                    Hari Ini
                </button>
                <button type="button" data-rentang="{{ $sevenDaysAgoStr }}|{{ $todayStr }}"
                        class="btn-rentang px-2.5 py-1 text-xs font-medium rounded-md bg-gray-100 hover:bg-blue-50 text-gray-700 hover:text-blue-700 transition cursor-pointer">
                    7 Hari Terakhir
                </button>
                <button type="button" data-rentang="{{ $monthStartStr }}|{{ $todayStr }}"
                        class="btn-rentang px-2.5 py-1 text-xs font-medium rounded-md bg-gray-100 hover:bg-blue-50 text-gray-700 hover:text-blue-700 transition cursor-pointer">
                    Bulan Ini
                </button>
            </div>

            <div class="flex items-center gap-2">
                <input type="text"
                       name="search"
                       value="{{ $filters['search'] }}"
                       placeholder="Cari NIS atau nama siswa..."
                       class="w-full sm:w-60 px-3.5 py-1.5 bg-gray-50 focus:bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                <button type="submit"
                        class="px-3.5 py-1.5 bg-gray-900 hover:bg-gray-800 text-white text-xs font-medium rounded-lg transition cursor-pointer shrink-0">
                    Terapkan
                </button>
                <a href="{{ route('admin.laporan.index') }}"
                   class="px-3 py-1.5 text-xs font-medium text-gray-500 hover:text-gray-800 shrink-0">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Total Siswa</p>
            <p class="text-xl font-bold text-gray-900 mt-1">{{ $rekapTotal['siswa'] }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Total Hadir</p>
            <p class="text-xl font-bold text-[#16434A] mt-1">{{ $rekapTotal['hadir'] }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Total Izin / Sakit</p>
            <p class="text-xl font-bold text-[#2563EB] mt-1">{{ $rekapTotal['izin_sakit'] }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Total Alfa</p>
            <p class="text-xl font-bold text-[#DC2626] mt-1">{{ $rekapTotal['alfa'] }}</p>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-semibold text-gray-800">Rekap Kehadiran Siswa</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    {{ $namaJurusanTerpilih }} • {{ $namaKelasTerpilih }} • {{ $periodeTampil }}
                </p>
            </div>
            <span class="text-xs font-medium text-gray-500">
                Menampilkan {{ $dataLaporan->count() }} siswa
            </span>
        </div>

        <div class="overflow-x-auto border border-gray-200 rounded-xl">
            <table class="w-full text-left text-sm" id="tabelLaporan">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">NIS</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Nama Siswa</th>
                        <th class="px-4 py-3 font-semibold whitespace-nowrap">Kelas</th>
                        <th class="px-4 py-3 font-semibold text-center whitespace-nowrap">Hadir</th>
                        <th class="px-4 py-3 font-semibold text-center whitespace-nowrap">Izin / Sakit</th>
                        <th class="px-4 py-3 font-semibold text-center whitespace-nowrap">Alfa</th>
                        <th class="px-4 py-3 font-semibold text-right whitespace-nowrap">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($dataLaporan as $row)
                        @php
                            $nis = data_get($row, 'nis', '-');
                            $namaSiswa = data_get($row, 'nama_siswa', '-');
                            $namaKelas = data_get($row, 'nama_kelas', '-');
                            $hadir = (int) data_get($row, 'hadir', 0);
                            $izinSakit = (int) data_get($row, 'izin_sakit', 0);
                            $alfa = (int) data_get($row, 'alfa', 0);
                            $keterangan = data_get($row, 'keterangan', '-');
                            $badgeType = data_get($row, 'badge_type', $alfa > 0 ? 'danger' : ($izinSakit > 0 ? 'warning' : 'success'));
                        @endphp
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $nis }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $namaSiswa }}</td>
                            <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $namaKelas }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-[#16434A]">{{ $hadir }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-[#2563EB]">{{ $izinSakit }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-[#DC2626]">{{ $alfa }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($badgeType === 'success')
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium bg-[#16434A]/10 text-[#16434A] border border-[#16434A]/20">
                                        {{ $keterangan }}
                                    </span>
                                @elseif ($badgeType === 'warning')
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium bg-[#2563EB]/10 text-[#2563EB] border border-[#2563EB]/20">
                                        {{ $keterangan }}
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium bg-[#DC2626]/10 text-[#DC2626] border border-[#DC2626]/20">
                                        {{ $keterangan }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                Tidak ada data kehadiran siswa untuk rentang tanggal atau filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6 pt-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-xs text-gray-400 text-center sm:text-left">
                Filter aktif: {{ $filters['tanggal_mulai'] }} s/d {{ $filters['tanggal_selesai'] }} • {{ $namaJurusanTerpilih }} • {{ $namaKelasTerpilih }}
            </p>

            <div class="flex flex-wrap items-center justify-end gap-2.5 w-full sm:w-auto">
                <a href="{{ route('admin.laporan.export.excel', $queryEkspor) }}"
                   class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm transition inline-flex items-center gap-2">
                    Ekspor Excel
                </a>

                <a href="{{ route('admin.laporan.export.pdf', $queryEkspor) }}"
                   class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium rounded-lg shadow-sm transition inline-flex items-center gap-2">
                    Ekspor PDF
                </a>

                <button type="button" onclick="window.print()"
                        class="px-4 py-2 bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm transition inline-flex items-center gap-2 cursor-pointer">
                    Cetak
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('formFilterLaporan');
        const selectJurusan = document.getElementById('filterJurusan');
        const selectKelas = document.getElementById('filterKelas');
        const inputMulai = document.getElementById('tanggalMulai');
        const inputSelesai = document.getElementById('tanggalSelesai');

        const semuaKelas = (@json($semuaKelas) || []).map(function (k) {
            return {
                id_kelas: Number(k.id_kelas),
                nama_kelas: String(k.nama_kelas),
                id_jurusan: k.id_jurusan !== null && k.id_jurusan !== undefined ? String(k.id_jurusan) : ''
            };
        });

        function perbaruiOpsiKelas() {
            if (!selectKelas) return;
            const jurusanId = selectJurusan ? String(selectJurusan.value || '') : '';
            const kelasSekarang = String(selectKelas.value || '');

            const daftarTersaring = jurusanId
                ? semuaKelas.filter(k => k.id_jurusan === jurusanId)
                : semuaKelas;

            selectKelas.innerHTML = '';

            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = jurusanId ? 'Semua Kelas di Jurusan Ini' : 'Semua Kelas';
            selectKelas.appendChild(defaultOpt);

            daftarTersaring.forEach(function (k) {
                const opt = document.createElement('option');
                opt.value = String(k.id_kelas);
                opt.textContent = k.nama_kelas;
                if (String(k.id_kelas) === kelasSekarang) {
                    opt.selected = true;
                }
                selectKelas.appendChild(opt);
            });

            if (kelasSekarang && !daftarTersaring.some(k => String(k.id_kelas) === kelasSekarang)) {
                selectKelas.value = '';
            }
        }

        selectJurusan?.addEventListener('change', function () {
            if (selectKelas) selectKelas.value = '';
            perbaruiOpsiKelas();
            form?.submit();
        });

        document.querySelectorAll('#formFilterLaporan .auto-submit').forEach(function (el) {
            el.addEventListener('change', function () {
                if (inputMulai && inputSelesai && inputMulai.value && inputSelesai.value) {
                    inputSelesai.min = inputMulai.value;
                    inputMulai.max = inputSelesai.value;
                }
                form?.submit();
            });
        });

        document.querySelectorAll('.btn-rentang').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const bagian = (this.dataset.rentang || '').split('|');
                if (bagian.length === 2 && inputMulai && inputSelesai) {
                    inputMulai.value = bagian[0];
                    inputSelesai.value = bagian[1];
                    inputSelesai.min = bagian[0];
                    inputMulai.max = bagian[1];
                    form?.submit();
                }
            });
        });
    });
</script>
@endpush