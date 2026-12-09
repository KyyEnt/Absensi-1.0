<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanController extends Controller
{
    private function authContext(): array
    {
        $user = Auth::user();
        $role = $user?->role;
        $isSuperAdmin = in_array($role, ['super_admin', 'superadmin'], true);

        return [
            'isSuperAdmin' => $isSuperAdmin,
            'idSekolah'    => (int) ($user?->id_sekolah ?? 0),
        ];
    }

    private function validatedFilters(Request $request): array
    {
        $today = Carbon::today()->toDateString();
        $firstOfMonth = Carbon::today()->startOfMonth()->toDateString();

        $filters = $request->validate([
            'tanggal_mulai'   => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d'],
            'id_jurusan'      => ['nullable', 'integer'],
            'id_kelas'        => ['nullable', 'integer'],
            'search'          => ['nullable', 'string', 'max:100'],
        ]);

        $tanggalMulai = $filters['tanggal_mulai'] ?? $firstOfMonth;
        $tanggalSelesai = $filters['tanggal_selesai'] ?? $today;

        if ($tanggalMulai > $tanggalSelesai) {
            [$tanggalMulai, $tanggalSelesai] = [$tanggalSelesai, $tanggalMulai];
        }

        $idJurusan = ! empty($filters['id_jurusan']) ? (int) $filters['id_jurusan'] : null;
        $idKelas = ! empty($filters['id_kelas']) ? (int) $filters['id_kelas'] : null;

        return [
            'tanggal_mulai'   => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'id_jurusan'      => $idJurusan,
            'id_kelas'        => $idKelas,
            'search'          => trim((string) ($filters['search'] ?? '')),
        ];
    }

    private function ambilKelasTersaring(array $ctx, ?int $idJurusan): Collection
    {
        $hasKelasJurusan = Schema::hasColumn('kelas', 'id_jurusan');
        $hasAnggotaJurusan = Schema::hasTable('anggota_kelas') && Schema::hasColumn('anggota_kelas', 'id_jurusan');

        $query = DB::table('kelas')
            ->when(! $ctx['isSuperAdmin'] && $ctx['idSekolah'] > 0, fn ($q) => $q->where('kelas.id_sekolah', $ctx['idSekolah']));

        if ($hasAnggotaJurusan) {
            $query->leftJoin('anggota_kelas as ak_j', function ($join) use ($ctx) {
                $join->on('ak_j.id_kelas', '=', 'kelas.id_kelas');
                if (! $ctx['isSuperAdmin'] && $ctx['idSekolah'] > 0) {
                    $join->where('ak_j.id_sekolah', '=', $ctx['idSekolah']);
                }
            });
        }

        if ($hasKelasJurusan && $hasAnggotaJurusan) {
            $query->selectRaw('kelas.id_kelas, kelas.nama_kelas, COALESCE(kelas.id_jurusan, MAX(ak_j.id_jurusan)) as id_jurusan')
                ->groupBy('kelas.id_kelas', 'kelas.nama_kelas', 'kelas.id_jurusan');
        } elseif ($hasKelasJurusan) {
            $query->select('kelas.id_kelas', 'kelas.nama_kelas', 'kelas.id_jurusan');
        } elseif ($hasAnggotaJurusan) {
            $query->selectRaw('kelas.id_kelas, kelas.nama_kelas, MAX(ak_j.id_jurusan) as id_jurusan')
                ->groupBy('kelas.id_kelas', 'kelas.nama_kelas');
        } else {
            $query->selectRaw('kelas.id_kelas, kelas.nama_kelas, NULL as id_jurusan');
        }

        if ($idJurusan) {
            $query->where(function ($q) use ($idJurusan, $hasKelasJurusan, $hasAnggotaJurusan) {$hasCondition = false;

                if ($hasKelasJurusan) {$q->where('kelas.id_jurusan', $idJurusan);$hasCondition = true;
                }

                if ($hasAnggotaJurusan) {
                    $method =$hasCondition ? 'orWhereExists' : 'whereExists';
                    $q->{$method}(function ($sub) use ($idJurusan) {$sub->selectRaw('1')
                            ->from('anggota_kelas as f')
                            ->whereColumn('f.id_kelas', 'kelas.id_kelas')
                            ->where('f.id_jurusan', $idJurusan);
                    });
                }
            });
        }

        return $query->orderBy('kelas.nama_kelas')->get()->map(function ($item) {
            return (object) [
                'id_kelas'   => (int) $item->id_kelas,
                'nama_kelas' => (string) $item->nama_kelas,
                'id_jurusan' => ! is_null($item->id_jurusan) ? (int)$item->id_jurusan : null,
            ];
        });
    }

    private function muatDataLaporan(array $filters, array$ctx): Collection
    {
        $mulai = Carbon::parse($filters['tanggal_mulai'])->startOfDay();
        $selesai = Carbon::parse($filters['tanggal_selesai'])->startOfDay();

        if ($mulai->gt($selesai)) {
            [$mulai,$selesai] = [$selesai,$mulai];
        }

        if ($mulai->isSameDay($selesai)) {$rows = collect(Laporan::ambilDataLaporan(
                'rekap_harian',
                $mulai->toDateString(),
                $filters['id_kelas'],$filters['id_jurusan'],
                $ctx['idSekolah'],$ctx['isSuperAdmin']
            ));
        } else {
            $akumulasi = [];
            $cursor =$mulai->copy();

            while ($cursor->lte($selesai)) {$harian = Laporan::ambilDataLaporan(
                    'rekap_harian',
                    $cursor->toDateString(),
                    $filters['id_kelas'],$filters['id_jurusan'],
                    $ctx['idSekolah'],$ctx['isSuperAdmin']
                );

                foreach ($harian as $item) {$key = (string) (data_get($item, 'nis') ?: data_get($item, 'nama_siswa'));
                    if (! isset($akumulasi[$key])) {
                        $akumulasi[$key] = [
                            'nis'        => data_get($item, 'nis', '-'),
                            'nama_siswa' => data_get($item, 'nama_siswa', '-'),
                            'nama_kelas' => data_get($item, 'nama_kelas', '-'),
                            'hadir'      => 0,
                            'izin_sakit' => 0,
                            'alfa'       => 0,
                        ];
                    }

                    $akumulasi[$key]['hadir'] += (int) data_get($item, 'hadir', 0);
                    $akumulasi[$key]['izin_sakit'] += (int) data_get($item, 'izin_sakit', 0);$akumulasi[$key]['alfa'] += (int) data_get($item, 'alfa', 0);
                }

                $cursor->addDay();
            }

            $rows = collect(array_values($akumulasi))->map(function ($r) {
                if ($r['alfa'] === 0 &&$r['izin_sakit'] === 0) {
                    $r['keterangan'] = 'Hadir Penuh';$r['badge_type'] = 'success';
                } elseif ($r['alfa'] === 0) {
                    $r['keterangan'] = 'Ada Izin / Sakit';$r['badge_type'] = 'warning';
                } else {
                    $r['keterangan'] = 'Alfa ' . $r['alfa'] . ' Hari';$r['badge_type'] = 'danger';
                }

                return $r;
            });
        }

        if ($filters['search'] !== '') {
            $keyword = mb_strtolower($filters['search']);
            $rows =$rows->filter(function ($item) use ($keyword) {
                $nis = mb_strtolower((string) data_get($item, 'nis', ''));
                $nama = mb_strtolower((string) data_get($item, 'nama_siswa', ''));
                $kelas = mb_strtolower((string) data_get($item, 'nama_kelas', ''));

                return str_contains($nis,$keyword)
                    || str_contains($nama,$keyword)
                    || str_contains($kelas,$keyword);
            })->values();
        }

        return $rows;
    }

    public function index(Request $request): View
    {
        $ctx = $this->authContext();$filters = $this->validatedFilters($request);

        $jurusanList = DB::table('jurusan')
            ->when(! $ctx['isSuperAdmin'] && $ctx['idSekolah'] > 0, fn ($q) => $q->where('id_sekolah',$ctx['idSekolah']))
            ->orderBy('nama_jurusan')
            ->get(['id_jurusan', 'nama_jurusan']);

        $semuaKelas = $this->ambilKelasTersaring($ctx, null);

        $kelasList =$filters['id_jurusan']
            ? $semuaKelas->filter(fn ($k) => (int) ($k->id_jurusan ?? 0) === (int) $filters['id_jurusan'])->values()
            : $semuaKelas;

        if ($filters['id_kelas'] && !$kelasList->contains('id_kelas', $filters['id_kelas'])) {$filters['id_kelas'] = null;
        }

        $dataLaporan =$this->muatDataLaporan($filters,$ctx);

        $rekapTotal = [
            'siswa'      => $dataLaporan->count(),
            'hadir'      => (int) $dataLaporan->sum(fn ($r) => (int) data_get($r, 'hadir', 0)),
            'izin_sakit' => (int) $dataLaporan->sum(fn ($r) => (int) data_get($r, 'izin_sakit', 0)),
            'alfa'       => (int)$dataLaporan->sum(fn ($r) => (int) data_get($r, 'alfa', 0)),
        ];

        $namaJurusanTerpilih =$filters['id_jurusan']
            ? ($jurusanList->firstWhere('id_jurusan',$filters['id_jurusan'])->nama_jurusan ?? 'Jurusan Terpilih')
            : 'Semua Jurusan';

        $namaKelasTerpilih =$filters['id_kelas']
            ? ($kelasList->firstWhere('id_kelas',$filters['id_kelas'])->nama_kelas ?? 'Kelas Terpilih')
            : 'Semua Kelas';

        $mulaiTampil = Carbon::parse($filters['tanggal_mulai'])->locale('id')->translatedFormat('d M Y');
        $selesaiTampil = Carbon::parse($filters['tanggal_selesai'])->locale('id')->translatedFormat('d M Y');

        return view('admin.Laporan.index', [
            'filters'             => $filters,
            'periodeTampil'       => $mulaiTampil . ' – ' .$selesaiTampil,
            'jurusanList'         => $jurusanList,
            'kelasList'           => $kelasList,
            'semuaKelas'          => $semuaKelas,
            'dataLaporan'         => $dataLaporan,
            'rekapTotal'          => $rekapTotal,
            'namaJurusanTerpilih' => $namaJurusanTerpilih,
            'namaKelasTerpilih'   => $namaKelasTerpilih,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $ctx = $this->authContext();$filters = $this->validatedFilters($request);
        $rows =$this->muatDataLaporan($filters,$ctx);

        $baseName = 'laporan-kehadiran-' . $filters['tanggal_mulai'] . '-sd-' .$filters['tanggal_selesai'];

        if (class_exists(Spreadsheet::class) && class_exists(Xlsx::class)) {
            $spreadsheet = new Spreadsheet();$sheet = $spreadsheet->getActiveSheet();$sheet->setTitle('Laporan Kehadiran');

            $sheet->setCellValue('A1', 'REKAPITULASI KEHADIRAN SISWA');
            $sheet->mergeCells('A1:H1');$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

            $sheet->setCellValue('A2', 'Periode: ' . $filters['tanggal_mulai'] . ' s/d ' .$filters['tanggal_selesai']);
            $sheet->mergeCells('A2:H2');$sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setARGB('FF4B5563');

            $headers = ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Hadir', 'Izin / Sakit', 'Alfa', 'Keterangan'];$headerRow = 4;

            foreach ($headers as$colIndex => $label) {$colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);$cellCoord = $colLetter .$headerRow;
                $sheet->setCellValue($cellCoord,$label);
                $sheet->getStyle($cellCoord)->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['argb' => 'FF111827'], 'size' => 10],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFF3F4F6'],
                    ],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD1D5DB']],
                    ],
                    'alignment' => [
                        'horizontal' => in_array($colIndex, [0, 4, 5, 6], true)
                            ? Alignment::HORIZONTAL_CENTER
                            : Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
            }

            $currentRow = 5;
            $totalHadir = 0;
            $totalIzin = 0;
            $totalAlfa = 0;

            foreach ($rows as $index =>$row) {
                $hadir = (int) data_get($row, 'hadir', 0);
                $izinSakit = (int) data_get($row, 'izin_sakit', 0);
                $alfa = (int) data_get($row, 'alfa', 0);

                $totalHadir +=$hadir;
                $totalIzin +=$izinSakit;
                $totalAlfa +=$alfa;

                $sheet->setCellValueExplicit("A{$currentRow}", $index + 1, DataType::TYPE_NUMERIC);$sheet->setCellValueExplicit("B{$currentRow}", (string) data_get($row, 'nis', '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$currentRow}", (string) data_get($row, 'nama_siswa', '-'), DataType::TYPE_STRING);$sheet->setCellValueExplicit("D{$currentRow}", (string) data_get($row, 'nama_kelas', '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("E{$currentRow}", $hadir, DataType::TYPE_NUMERIC);$sheet->setCellValueExplicit("F{$currentRow}", $izinSakit, DataType::TYPE_NUMERIC);
                $sheet->setCellValueExplicit("G{$currentRow}", $alfa, DataType::TYPE_NUMERIC);$sheet->setCellValueExplicit("H{$currentRow}", (string) data_get($row, 'keterangan', '-'), DataType::TYPE_STRING);

                $sheet->getStyle("A{$currentRow}:H{$currentRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE5E7EB']],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$currentRow}:G{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $currentRow++;
            }

            if ($rows->isNotEmpty()) {
                $sheet->setCellValue("A{$currentRow}", 'Total Rekapitulasi');
                $sheet->mergeCells("A{$currentRow}:D{$currentRow}");
                $sheet->setCellValueExplicit("E{$currentRow}", $totalHadir, DataType::TYPE_NUMERIC);
                $sheet->setCellValueExplicit("F{$currentRow}", $totalIzin, DataType::TYPE_NUMERIC);$sheet->setCellValueExplicit("G{$currentRow}", $totalAlfa, DataType::TYPE_NUMERIC);
                $sheet->setCellValue("H{$currentRow}", '');

                $sheet->getStyle("A{$currentRow}:H{$currentRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFF9FAFB'],
                    ],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD1D5DB']],
                    ],
                ]);
                $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("E{$currentRow}:G{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            foreach (range('A', 'H') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);

            return response()->streamDownload(function () use ($writer) {$writer->save('php://output');
            }, $baseName . '.xlsx', [
                'Content-Type'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'max-age=0',
            ]);
        }

        return response()->streamDownload(function () use ($rows, $filters) {$out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Periode', $filters['tanggal_mulai'] . ' s/d ' .$filters['tanggal_selesai']], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Hadir', 'Izin / Sakit', 'Alfa', 'Keterangan'], ';');

            foreach ($rows as $index =>$row) {
                fputcsv($out, [$index + 1,
                    data_get($row, 'nis', '-'),
                    data_get($row, 'nama_siswa', '-'),
                    data_get($row, 'nama_kelas', '-'),
                    (int) data_get($row, 'hadir', 0),
                    (int) data_get($row, 'izin_sakit', 0),
                    (int) data_get($row, 'alfa', 0),
                    data_get($row, 'keterangan', '-'),
                ], ';');
            }

            fclose($out);
        }, $baseName . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $ctx = $this->authContext();$filters = $this->validatedFilters($request);
        $rows =$this->muatDataLaporan($filters,$ctx);

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.Laporan.cetak', [
                'filters' => $filters,
                'rows'    => $rows,
            ])->setPaper('a4', 'landscape');

            return $pdf->download('laporan-kehadiran-' . $filters['tanggal_mulai'] . '-sd-' .$filters['tanggal_selesai'] . '.pdf');
        }

        return view('admin.Laporan.cetak', [
            'filters' => $filters,
            'rows'    => $rows,
        ]);
    }
}