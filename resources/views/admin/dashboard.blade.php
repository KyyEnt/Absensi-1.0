@extends('layouts.app')

@section('title', 'Dashboard Kehadiran - AbsensiRFID')

@section('content')
    <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Dashboard Kehadiran</h1>
            <p class="text-sm text-gray-500 mt-1">
                {{ $referenceDate->translatedFormat('l, d F Y') }} - Data terhubung database
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ request()->fullUrlWithQuery(['periode' => '1d']) }}"
               class="px-4 py-2 text-sm font-medium rounded-lg shadow-sm {{ $periode === '1d' ? 'bg-[#2563EB] text-white' : 'bg-white border border-gray-300 text-gray-600 hover:bg-gray-50' }}">
                1 Hari
            </a>
            <a href="{{ request()->fullUrlWithQuery(['periode' => '7d']) }}"
               class="px-4 py-2 text-sm font-medium rounded-lg shadow-sm {{ $periode === '7d' ? 'bg-[#2563EB] text-white' : 'bg-white border border-gray-300 text-gray-600 hover:bg-gray-50' }}">
                1 Minggu
            </a>
            <a href="{{ request()->fullUrlWithQuery(['periode' => '30d']) }}"
               class="px-4 py-2 text-sm font-medium rounded-lg shadow-sm {{ $periode === '30d' ? 'bg-[#2563EB] text-white' : 'bg-white border border-gray-300 text-gray-600 hover:bg-gray-50' }}">
                1 Bulan
            </a>
            <button type="button" onclick="window.print()"
                    class="px-4 py-2 bg-white border border-gray-300 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 md:ml-2">
                Ekspor
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <p class="text-sm text-gray-500 font-medium">Total Siswa Aktif</p>
            <p class="text-3xl font-bold mt-2 text-gray-800">{{ $totalSiswa }}</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm border-l-4 border-l-[#16434A]">
            <p class="text-sm text-gray-500 font-medium">Jumlah Hadir</p>
            <p class="text-3xl font-bold mt-2 text-[#16434A]">{{ $jumlahHadir }}</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm border-l-4 border-l-[#DC2626]">
            <p class="text-sm text-gray-500 font-medium">Belum Hadir / Alfa</p>
            <p class="text-3xl font-bold mt-2 text-[#DC2626]">{{ $belumHadir }}</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm border-l-4 border-l-[#2563EB]">
            <p class="text-sm text-gray-500 font-medium">Izin / Sakit</p>
            <p class="text-3xl font-bold mt-2 text-[#2563EB]">{{ $jumlahIzin }}</p>
        </div>
    </div>

    @php
        $totalTapPeriode = collect($chartValues ?? [])->sum();
        $jumlahTitik = count($chartValues ?? []);
        $rataRataTap = $jumlahTitik > 0 ? round($totalTapPeriode / $jumlahTitik, 1) : 0;
    @endphp

    <div class="flex flex-col lg:flex-row gap-6 mb-6">
        <div class="flex-[2] bg-white p-5 border border-gray-200 rounded-xl shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-md font-semibold text-gray-800">Grafik Kehadiran (Tap Masuk)</h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Total <span class="font-semibold text-gray-700">{{ $totalTapPeriode }}</span> tap masuk
                        &middot; Rata-rata <span class="font-semibold text-gray-700">{{ $rataRataTap }}</span> / interval
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#2563EB] bg-blue-50 px-2.5 py-1 rounded-full self-start sm:self-auto">
                    <span class="w-2 h-2 rounded-full bg-[#2563EB]"></span>
                    Diagram Batang
                </span>
            </div>
            <div class="h-64 w-full">
                <canvas id="kehadiranChart"></canvas>
            </div>
        </div>

        <div class="flex-1 bg-white p-5 border border-gray-200 rounded-xl shadow-sm overflow-y-auto" style="max-height: 350px;">
            <h3 class="text-md font-semibold text-gray-800 mb-4">Absen Kelas</h3>
            <div class="space-y-4">
                @forelse($rekapKelas as $item)
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-gray-700">{{ $item['nama_kelas'] }}</span>
                            <span class="font-medium text-gray-900">{{ $item['hadir'] }} / {{ $item['total'] }} siswa</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="{{ $item['hadir'] < $item['total'] ? 'bg-[#DC2626]' : 'bg-[#16434A]' }} h-2 rounded-full"
                                 style="width: {{ $item['rasio_lebar'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Belum ada data kelas untuk sekolah ini.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col flex-1 min-h-[300px]">
        <div class="p-4 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-green-500 animate-pulse"></span>
                Live Absen Kehadiran
            </h3>
            <span class="text-xs text-gray-500">{{ count($liveAbsen) }} aktivitas terbaru</span>
        </div>

        <div class="overflow-y-auto flex-1 p-2">
            <table class="w-full text-left text-sm">
                <tbody class="divide-y divide-gray-100">
                    @forelse($liveAbsen as $absen)
                    @php
                        $status = strtolower($absen->status ?? 'hadir');
                        $badgeClass = match($status) {
                            'terlambat' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'izin', 'sakit' => 'bg-blue-50 text-[#2563EB] border-blue-200',
                            'alfa', 'tidak hadir' => 'bg-red-50 text-[#DC2626] border-red-200',
                            default => 'bg-[#16434A]/10 text-[#16434A] border-[#16434A]/20',
                        };
                        $badgeLabel = ucfirst($status);
                    @endphp
                    <tr class="hover:bg-gray-50 transition group">
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-900">{{ $absen->anggotaKelas->siswa->nama_siswa ?? 'Tidak Diketahui' }}</p>
                            <p class="text-xs text-gray-500">{{ $absen->anggotaKelas->kelas->nama_kelas ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-gray-600">
                            {{ \Carbon\Carbon::parse($absen->waktu_absensi)->format('H:i:s') }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium border {{ $badgeClass }}">
                                {{ $badgeLabel }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-gray-500">Belum ada data tap masuk pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const barValueLabelsPlugin = {
        id: 'barValueLabelsPlugin',
        afterDatasetsDraw(chart) {
            const { ctx } = chart;
            const meta = chart.getDatasetMeta(0);
            if (!meta || meta.hidden) return;

            ctx.save();
            ctx.font = '600 11px sans-serif';
            ctx.fillStyle = '#374151';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';

            meta.data.forEach((barElement, index) => {
                const value = chart.data.datasets[0].data[index];
                if (value !== null && value !== undefined && Number(value) > 0) {
                    ctx.fillText(value, barElement.x, barElement.y - 4);
                }
            });

            ctx.restore();
        }
    };

    const ctx = document.getElementById('kehadiranChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($chartLabels),
            datasets: [{
                label: 'Jumlah Tap Masuk',
                data: @json($chartValues),
                backgroundColor: 'rgba(37, 99, 235, 0.82)',
                hoverBackgroundColor: '#1D4ED8',
                borderColor: '#2563EB',
                borderWidth: 1,
                borderRadius: 6,
                maxBarThickness: 42
            }]
        },
        plugins: [barValueLabelsPlugin],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#111827',
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            const val = context.parsed.y ?? 0;
                            return ` ${context.dataset.label}: ${val} siswa`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: '#4B5563',
                        font: { size: 12 }
                    }
                },
                y: {
                    beginAtZero: true,
                    grace: '12%',
                    ticks: {
                        precision: 0,
                        color: '#4B5563',
                        font: { size: 12 },
                        callback: function(value) {
                            return Number.isInteger(value) ? value : '';
                        }
                    },
                    grid: {
                        color: 'rgba(229, 231, 235, 0.8)'
                    }
                }
            }
        }
    });
</script>
@endpush