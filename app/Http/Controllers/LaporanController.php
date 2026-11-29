<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $role = $user?->role;
        $isSuperAdmin = in_array($role, ['super_admin', 'superadmin'], true);
        $idSekolah = (int) ($user?->id_sekolah ?? 0);

        $validIds = array_column(Laporan::JENIS_LAPORAN, 'id');

        $filters = $request->validate([
            'jenis'      => ['nullable', Rule::in($validIds)],
            'periode'    => ['nullable', 'date_format:Y-m-d'],
            'id_kelas'   => ['nullable', 'integer'],
            'id_jurusan' => ['nullable', 'integer'],
        ]);

        $jenisAktif = $filters['jenis'] ?? 'rekap_bulanan';
        $periode = $filters['periode'] ?? Laporan::resolveTanggalAcuan($idSekolah, $isSuperAdmin);
        $idKelas = $filters['id_kelas'] ?? null;
        $idJurusan = $filters['id_jurusan'] ?? null;

        $jenisObj = collect(Laporan::JENIS_LAPORAN)->firstWhere('id', $jenisAktif)
            ?? Laporan::JENIS_LAPORAN[0];

        $kelasList = DB::table('kelas')
            ->when(! $isSuperAdmin && $idSekolah > 0, fn ($q) => $q->where('id_sekolah', $idSekolah))
            ->orderBy('nama_kelas')
            ->get(['id_kelas', 'nama_kelas']);

        $jurusanList = DB::table('jurusan')
            ->when(! $isSuperAdmin && $idSekolah > 0, fn ($q) => $q->where('id_sekolah', $idSekolah))
            ->orderBy('nama_jurusan')
            ->get(['id_jurusan', 'nama_jurusan']);

        $dataLaporan = Laporan::ambilDataLaporan(
            jenis: $jenisAktif,
            tanggalAcuan: $periode,
            idKelas: $idKelas,
            idJurusan: $idJurusan,
            idSekolah: $idSekolah,
            isSuperAdmin: $isSuperAdmin
        );

        $namaKelasTerpilih = $idKelas
            ? ($kelasList->firstWhere('id_kelas', (int) $idKelas)->nama_kelas ?? 'Kelas Terpilih')
            : 'Semua Kelas';

        $namaJurusanTerpilih = $idJurusan
            ? ($jurusanList->firstWhere('id_jurusan', (int) $idJurusan)->nama_jurusan ?? 'Jurusan Terpilih')
            : 'Semua Jurusan';

        return view('admin.Laporan.index', [
            'jenisLaporanList'    => Laporan::JENIS_LAPORAN,
            'jenisAktif'          => $jenisAktif,
            'judulLaporan'        => $jenisObj['label'],
            'periode'             => $periode,
            'tanggalTampil'       => Carbon::parse($periode)->locale('id')->translatedFormat('l, d F Y'),
            'idKelas'             => $idKelas,
            'idJurusan'           => $idJurusan,
            'kelasList'           => $kelasList,
            'jurusanList'         => $jurusanList,
            'dataLaporan'         => $dataLaporan,
            'namaKelasTerpilih'   => $namaKelasTerpilih,
            'namaJurusanTerpilih' => $namaJurusanTerpilih,
        ]);
    }
}