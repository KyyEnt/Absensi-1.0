<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kehadiran ({{ $filters['tanggal_mulai'] }} s/d {{ $filters['tanggal_selesai'] }})</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111827;
            margin: 24px;
        }
        .header {
            border-bottom: 2px solid #1f2937;
            padding-bottom: 10px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .header h1 {
            margin: 0 0 4px 0;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header p {
            margin: 0;
            font-size: 10.5px;
            color: #4b5563;
        }
        .meta {
            margin-bottom: 14px;
            font-size: 10.5px;
            color: #374151;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
        }
        th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }
        th.center, td.center { text-align: center; }
        th.right, td.right { text-align: right; }
        tfoot td {
            background-color: #f9fafb;
            font-weight: bold;
        }
        .footer-note {
            font-size: 9.5px;
            color: #6b7280;
            margin-top: 8px;
        }
        @media print {
            body { margin: 12px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    @php
        $collection = collect($rows ?? []);
        $totalHadir = $collection->sum(fn ($r) => (int) data_get($r, 'hadir', 0));
        $totalIzin = $collection->sum(fn ($r) => (int) data_get($r, 'izin_sakit', 0));
        $totalAlfa = $collection->sum(fn ($r) => (int) data_get($r, 'alfa', 0));
    @endphp

    <div class="header">
        <div>
            <h1>Rekapitulasi Kehadiran Siswa</h1>
            <p>Rentang Tanggal: <strong>{{ $filters['tanggal_mulai'] }}</strong> s/d <strong>{{ $filters['tanggal_selesai'] }}</strong></p>
        </div>
        <div class="meta" style="margin-bottom:0; text-align:right;">
            Dicetak: {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    <div class="meta">
        <strong>Total Siswa:</strong> {{ $collection->count() }} &nbsp;|&nbsp;
        <strong>Hadir:</strong> {{ $totalHadir }} &nbsp;|&nbsp;
        <strong>Izin / Sakit:</strong> {{ $totalIzin }} &nbsp;|&nbsp;
        <strong>Alfa:</strong> {{ $totalAlfa }}
    </div>

    <table>
        <thead>
            <tr>
                <th class="center" style="width: 36px;">No</th>
                <th style="width: 110px;">NIS</th>
                <th>Nama Siswa</th>
                <th style="width: 120px;">Kelas</th>
                <th class="center" style="width: 65px;">Hadir</th>
                <th class="center" style="width: 80px;">Izin / Sakit</th>
                <th class="center" style="width: 60px;">Alfa</th>
                <th class="right" style="width: 125px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($collection as $i => $row)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td>{{ data_get($row, 'nis', '-') }}</td>
                    <td>{{ data_get($row, 'nama_siswa', '-') }}</td>
                    <td>{{ data_get($row, 'nama_kelas', '-') }}</td>
                    <td class="center">{{ (int) data_get($row, 'hadir', 0) }}</td>
                    <td class="center">{{ (int) data_get($row, 'izin_sakit', 0) }}</td>
                    <td class="center">{{ (int) data_get($row, 'alfa', 0) }}</td>
                    <td class="right">{{ data_get($row, 'keterangan', '-') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center" style="padding: 16px; color: #6b7280;">
                        Tidak ada data kehadiran pada rentang tanggal yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($collection->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="4" class="right">Total Rekapitulasi</td>
                    <td class="center">{{ $totalHadir }}</td>
                    <td class="center">{{ $totalIzin }}</td>
                    <td class="center">{{ $totalAlfa }}</td>
                    <td></td>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="footer-note">
        Dokumen ini dihasilkan otomatis oleh sistem AbsensiRFID.
    </div>
</body>
</html>