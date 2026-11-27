@extends('layouts.app')

@section('title', 'Laporan Kehadiran - AbsensiRFID')

@section('content')
    {{-- Header Halaman --}}
    <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Laporan</h1>
            <p class="text-sm text-gray-500 mt-1">Buat, Jadwalkan, dan Unduh laporan kehadiran</p>
        </div>
        <div class="text-left md:text-right">
            <span class="inline-block text-xs font-medium px-3 py-1.5 rounded-lg bg-white border border-gray-200 text-gray-600 shadow-sm">
                {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
            </span>
        </div>
    </div>

    {{-- Kontainer Utama 2 Kolom (Sesuai Wireframe) --}}
    <div class="flex flex-col lg:flex-row gap-6 items-start">
        
        {{-- Kolom Kiri: Jenis Laporan --}}
        <div class="w-full lg:w-64 bg-white p-5 rounded-xl border border-gray-200 shadow-sm shrink-0">
            <h2 class="text-base font-semibold text-gray-800 mb-4 pb-3 border-b border-gray-100">
                Jenis Laporan
            </h2>
            
            @php
                $jenisLaporanList = [
                    ['id' => 'rekap_bulanan', 'label' => 'Rekap bulanan per kelas'],
                    ['id' => 'rekap_siswa', 'label' => 'Rekap per siswa'],
                    ['id' => 'keterlambatan', 'label' => 'Keterlambatan'],
                    ['id' => 'ketidakhadiran', 'label' => 'Ketidakhadiran'],
                    ['id' => 'rekap_semester', 'label' => 'Rekap semester'],
                    ['id' => 'log_perangkat', 'label' => 'Log perangkat & Tap'],
                ];
            @endphp

            <nav class="space-y-1.5" id="menuJenisLaporan">
                @foreach ($jenisLaporanList as $index => $item)
                    <button type="button"
                        onclick="pilihJenisLaporan('{{ $item['id'] }}', '{{ $item['label'] }}', this)"
                        class="jenis-btn w-full text-left px-3.5 py-2.5 rounded-lg text-sm font-medium transition flex items-center justify-between {{ $index === 0 ? 'bg-[#2563EB]/10 text-[#2563EB] border border-[#2563EB]/20' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border border-transparent' }}">
                        <span>{{ $item['label'] }}</span>
                        <span class="dot-indicator w-1.5 h-1.5 rounded-full bg-[#2563EB] {{ $index === 0 ? '' : 'hidden' }}"></span>
                    </button>
                @endforeach
            </nav>
        </div>

        {{-- Kolom Kanan: Pengaturan Laporan & Tampilan Daftar Siswa --}}
        <div class="flex-1 w-full bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex flex-col justify-between min-h-[540px]">
            <div>
                {{-- Judul Pengaturan Laporan --}}
                <div class="flex flex-wrap items-center justify-between gap-2 mb-5 pb-4 border-b border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-800" id="judulPengaturan">
                        Pengaturan Laporan - Rekap Bulanan per Kelas
                    </h2>
                    <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-gray-100 text-gray-600">
                        Mode Pratinjau Statis
                    </span>
                </div>

                {{-- Filter Bar (Periode, Kelas, Jurusan) --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div>
                        <label for="filterPeriode" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                            Periode
                        </label>
                        <input type="date" id="filterPeriode" value="{{ date('Y-m-d') }}" onchange="filterTabel()"
                            class="w-full px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB]">
                    </div>

                    <div>
                        <label for="filterKelas" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                            Kelas
                        </label>
                        <select id="filterKelas" onchange="filterTabel()"
                            class="w-full px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB]">
                            <option value="all">Semua Kelas</option>
                            <option value="X RPL 1">X RPL 1</option>
                            <option value="XI TKJ 1">XI TKJ 1</option>
                            <option value="XII AKL 2">XII AKL 2</option>
                        </select>
                    </div>

                    <div>
                        <label for="filterJurusan" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                            Jurusan
                        </label>
                        <select id="filterJurusan" onchange="filterTabel()"
                            class="w-full px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB]">
                            <option value="all">Semua Jurusan</option>
                            <option value="RPL">Rekayasa Perangkat Lunak (RPL)</option>
                            <option value="TKJ">Teknik Komputer & Jaringan (TKJ)</option>
                            <option value="AKL">Akuntansi & Keuangan Lembaga (AKL)</option>
                        </select>
                    </div>
                </div>

                {{-- Subjudul Daftar Siswa --}}
                <div class="flex items-center justify-between mb-3">
                    <p class="text-sm font-medium text-gray-700" id="subjudulTabel">
                        Tampilan daftar siswa beserta keterangan kehadiran
                    </p>
                    <span class="text-xs text-gray-500" id="jumlahDataInfo">Menampilkan 6 siswa</span>
                </div>

                {{-- Data Statis Sementara (Sesuai Struktur Tabel db_absensi.sql) --}}
                @php
                    $dataLaporanStatis = [
                        ['nis' => '24101001', 'nama' => 'Ahmad Fauzi Ramadhan', 'kelas' => 'X RPL 1', 'jurusan' => 'RPL', 'hadir' => 21, 'izin' => 1, 'sakit' => 0, 'alfa' => 0, 'tap' => '06:42:10', 'status' => 'Hadir'],
                        ['nis' => '24101002', 'nama' => 'Siti Nurhaliza Putri', 'kelas' => 'X RPL 1', 'jurusan' => 'RPL', 'hadir' => 22, 'izin' => 0, 'sakit' => 0, 'alfa' => 0, 'tap' => '06:35:04', 'status' => 'Hadir'],
                        ['nis' => '23102014', 'nama' => 'Budi Santoso', 'kelas' => 'XI TKJ 1', 'jurusan' => 'TKJ', 'hadir' => 19, 'izin' => 1, 'sakit' => 1, 'alfa' => 1, 'tap' => '07:12:45', 'status' => 'Terlambat'],
                        ['nis' => '23102018', 'nama' => 'Dewi Lestari Anggraini', 'kelas' => 'XI TKJ 1', 'jurusan' => 'TKJ', 'hadir' => 20, 'izin' => 0, 'sakit' => 2, 'alfa' => 0, 'tap' => '-', 'status' => 'Sakit'],
                        ['nis' => '22103005', 'nama' => 'Rizky Pratama Wijaya', 'kelas' => 'XII AKL 2', 'jurusan' => 'AKL', 'hadir' => 18, 'izin' => 2, 'sakit' => 0, 'alfa' => 2, 'tap' => '-', 'status' => 'Alfa'],
                        ['nis' => '22103009', 'nama' => 'Nabila Khoirunnisa', 'kelas' => 'XII AKL 2', 'jurusan' => 'AKL', 'hadir' => 21, 'izin' => 1, 'sakit' => 0, 'alfa' => 0, 'tap' => '06:48:19', 'status' => 'Hadir'],
                    ];
                @endphp

                {{-- Tabel Daftar Siswa --}}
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
                        <tbody class="divide-y divide-gray-100" id="tbodyLaporan">
                            @foreach ($dataLaporanStatis as $row)
                                <tr class="hover:bg-gray-50 transition baris-siswa"
                                    data-kelas="{{ $row['kelas'] }}"
                                    data-jurusan="{{ $row['jurusan'] }}">
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row['nis'] }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $row['nama'] }}</td>
                                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $row['kelas'] }}</td>
                                    <td class="px-4 py-3 text-center font-semibold text-[#16434A]">{{ $row['hadir'] }}</td>
                                    <td class="px-4 py-3 text-center font-semibold text-[#2563EB]">{{ $row['izin'] + $row['sakit'] }}</td>
                                    <td class="px-4 py-3 text-center font-semibold text-[#DC2626]">{{ $row['alfa'] }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        @if ($row['status'] === 'Hadir')
                                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium bg-[#16434A]/10 text-[#16434A] border border-[#16434A]/20">
                                                Lengkap ({{ round(($row['hadir'] / 22) * 100) }}%)
                                            </span>
                                        @elseif ($row['status'] === 'Terlambat' || $row['status'] === 'Sakit')
                                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium bg-[#2563EB]/10 text-[#2563EB] border border-[#2563EB]/20">
                                                {{ $row['status'] }} ({{ round(($row['hadir'] / 22) * 100) }}%)
                                            </span>
                                        @else
                                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium bg-[#DC2626]/10 text-[#DC2626] border border-[#DC2626]/20">
                                                Perlu Perhatian ({{ round(($row['hadir'] / 22) * 100) }}%)
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            <tr id="barisKosong" class="hidden">
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                    Tidak ada data siswa untuk filter kelas/jurusan yang dipilih.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Footer Card: Tombol Cetak Laporan di Pojok Kanan Bawah --}}
            <div class="mt-6 pt-4 border-t border-gray-100 flex flex-col md:flex-row items-center justify-between gap-4">
                <p class="text-xs text-gray-400 text-center md:text-left" id="infoFilterAktif">
                    Filter aktif: Semua Kelas • Semua Jurusan
                </p>
                <button type="button" onclick="window.print()"
                    class="w-full md:w-auto px-5 py-2.5 bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak Laporan
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function pilihJenisLaporan(id, label, btnElement) {
        // Reset semua tombol menu jenis laporan
        document.querySelectorAll('.jenis-btn').forEach(btn => {
            btn.classList.remove('bg-[#2563EB]/10', 'text-[#2563EB]', 'border-[#2563EB]/20');
            btn.classList.add('text-gray-600', 'hover:bg-gray-50', 'hover:text-gray-900', 'border-transparent');
            btn.querySelector('.dot-indicator').classList.add('hidden');
        });

        // Aktifkan tombol yang diklik
        btnElement.classList.remove('text-gray-600', 'hover:bg-gray-50', 'hover:text-gray-900', 'border-transparent');
        btnElement.classList.add('bg-[#2563EB]/10', 'text-[#2563EB]', 'border-[#2563EB]/20');
        btnElement.querySelector('.dot-indicator').classList.remove('hidden');

        // Ubah judul pengaturan laporan secara dinamis
        const judulFormatted = label.charAt(0).toUpperCase() + label.slice(1);
        document.getElementById('judulPengaturan').textContent = 'Pengaturan Laporan - ' + judulFormatted;
    }

    function filterTabel() {
        const kelas = document.getElementById('filterKelas').value;
        const jurusan = document.getElementById('filterJurusan').value;
        const periode = document.getElementById('filterPeriode').value;
        const baris = document.querySelectorAll('.baris-siswa');
        let tampilCount = 0;

        baris.forEach(tr => {
            const matchKelas = (kelas === 'all' || tr.dataset.kelas === kelas);
            const matchJurusan = (jurusan === 'all' || tr.dataset.jurusan === jurusan);

            if (matchKelas && matchJurusan) {
                tr.classList.remove('hidden');
                tampilCount++;
            } else {
                tr.classList.add('hidden');
            }
        });

        document.getElementById('barisKosong').classList.toggle('hidden', tampilCount > 0);
        document.getElementById('jumlahDataInfo').textContent = `Menampilkan ${tampilCount} siswa`;

        const labelKelas = kelas === 'all' ? 'Semua Kelas' : kelas;
        const labelJurusan = jurusan === 'all' ? 'Semua Jurusan' : jurusan;
        
        // Memperbaiki string interpolation yang sebelumnya error
        document.getElementById('infoFilterAktif').textContent = `Filter aktif: ${periode} • ${labelKelas} • ${labelJurusan}`;
    }
</script>
@endpush