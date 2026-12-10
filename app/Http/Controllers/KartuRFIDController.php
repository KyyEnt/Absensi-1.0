<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KartuRFIDController extends Controller
{
    private function authContext(): array
    {
        $user = Auth::user();
        $role = $user?->role;
        $isSuperAdmin = in_array($role, ['super_admin', 'superadmin'], true);

        return [
            'isSuperAdmin' => $isSuperAdmin,
            'idSekolah' => (int) ($user?->id_sekolah ?? 0),
        ];
    }

    public function index(Request $request): View
    {
        $ctx = $this->authContext();
        $hasSchoolFilter = !$ctx['isSuperAdmin'];

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,hilang,belum_dipasang'],
        ]);

        $baseSiswa = Siswa::query()
            ->when($hasSchoolFilter, fn($q) => $q->where('id_sekolah', $ctx['idSekolah']));

        $kartuAktif = (clone $baseSiswa)
            ->whereNotNull('rfid_code')
            ->where('rfid_code', '<>', '')
            ->where('status_siswa', 'Aktif')
            ->count();

        $kartuHilang = DB::table('kartu_rfid')
            ->when($hasSchoolFilter, fn($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->where('status_kartu', 'hilang')
            ->count();

        $belumDipasang = (clone $baseSiswa)
            ->where(function ($q) {
                $q->whereNull('rfid_code')->orWhere('rfid_code', '');
            })
            ->count();

        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';

        $hasMatchingLostCard = false;
        if ($search !== '') {
            $hasMatchingLostCard = DB::table('kartu_rfid')
                ->when($hasSchoolFilter, fn($q) => $q->where('id_sekolah', $ctx['idSekolah']))
                ->where('status_kartu', 'hilang')
                ->where('rfid_code', 'like', "%{$search}%")
                ->exists();
        }

        // Opsi 1: jika filter status 'hilang' dipilih, atau pencarian cocok dengan kartu 'hilang' di kartu_rfid,
        // ambil baris dari kartu_rfid (status_kartu = 'hilang') lalu leftJoin ke siswa & kelas.
        if ($status === 'hilang' || ($status === '' && $hasMatchingLostCard)) {
            $latestAnggota = DB::table('anggota_kelas')
                ->select('id_siswa', DB::raw('MAX(id_anggota_kelas) as max_id_ak'))
                ->groupBy('id_siswa');

            $lostQuery = DB::table('kartu_rfid as kr')
                ->leftJoin('siswa as s', function ($join) use ($ctx, $hasSchoolFilter) {
                    $join->on('kr.rfid_code', '=', 's.rfid_code');
                    if ($hasSchoolFilter) {
                        $join->where('s.id_sekolah', '=', $ctx['idSekolah']);
                    }
                })
                ->leftJoinSub($latestAnggota, 'ak_latest', function ($join) {
                    $join->on('s.id_siswa', '=', 'ak_latest.id_siswa');
                })
                ->leftJoin('anggota_kelas as ak', 'ak_latest.max_id_ak', '=', 'ak.id_anggota_kelas')
                ->leftJoin('kelas as k', 'ak.id_kelas', '=', 'k.id_kelas')
                ->where('kr.status_kartu', 'hilang')
                ->when($hasSchoolFilter, fn($q) => $q->where('kr.id_sekolah', $ctx['idSekolah']))
                ->select(
                    'kr.id_kartu',
                    'kr.rfid_code',
                    'kr.status_kartu',
                    's.id_siswa',
                    's.nama_siswa',
                    's.nis',
                    'k.nama_kelas'
                );

            if ($search !== '') {
                $lostQuery->where(function ($q) use ($search) {
                    $q->where('kr.rfid_code', 'like', "%{$search}%")
                        ->orWhere('s.nama_siswa', 'like', "%{$search}%")
                        ->orWhere('s.nis', 'like', "%{$search}%");
                });
            }

            $rowsList = $lostQuery->orderBy('kr.rfid_code')->paginate(10)->withQueryString();
            $modeHilang = true;
        } else {
            $query = (clone $baseSiswa)->with('anggotaKelas.kelas');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_siswa', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('rfid_code', 'like', "%{$search}%");
                });
            }

            if ($status === 'belum_dipasang') {
                $query->where(function ($q) {
                    $q->whereNull('rfid_code')->orWhere('rfid_code', '');
                });
            } elseif ($status === 'aktif') {
                $query->whereNotNull('rfid_code')
                    ->where('rfid_code', '<>', '');
            }

            $rowsList = $query->orderBy('nama_siswa')->paginate(10)->withQueryString();
            $modeHilang = false;
        }

        $calonSiswaList = (clone $baseSiswa)
            ->where(function ($q) {
                $q->whereNull('rfid_code')->orWhere('rfid_code', '');
            })
            ->orderBy('nama_siswa')
            ->get(['id_siswa', 'nama_siswa', 'nis']);

        $kartuTersedia = DB::table('kartu_rfid')
            ->when($hasSchoolFilter, fn($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->where('status_kartu', 'belum_dipasangkan')
            ->orderBy('rfid_code')
            ->pluck('rfid_code');

        return view('admin.kartu-rfid', compact(
            'rowsList',
            'modeHilang',
            'calonSiswaList',
            'kartuTersedia',
            'kartuAktif',
            'kartuHilang',
            'belumDipasang',
            'filters'
        ));
    }

    public function edit($id): View
    {
        $ctx = $this->authContext();

        $siswa = Siswa::query()
            ->when(
                !$ctx['isSuperAdmin'],
                fn($q) => $q->where('id_sekolah', $ctx['idSekolah'])
            )
            ->findOrFail($id);

        return view('admin.kartu-rfid-edit', compact('siswa'));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $ctx = $this->authContext();
        $hasSchoolFilter = !$ctx['isSuperAdmin'];

        $siswa = Siswa::query()
            ->when(
                $hasSchoolFilter,
                fn($q) => $q->where('id_sekolah', $ctx['idSekolah'])
            )
            ->findOrFail($id);

        $data = $request->validate([
            'rfid_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('siswa', 'rfid_code')
                    ->ignore($siswa->id_siswa, 'id_siswa'),
            ],
        ], [
            'rfid_code.required' => 'Kode RFID wajib diisi.',
            'rfid_code.unique' => 'Kode RFID sudah digunakan siswa lain.',
        ]);

        $rfidCode = trim($data['rfid_code']);

        // Periksa apakah kartu berstatus hilang
        $kartuHilang = DB::table('kartu_rfid')
            ->where('rfid_code', $rfidCode)
            ->where('status_kartu', 'hilang')
            ->when(
                $hasSchoolFilter,
                fn($q) => $q->where('id_sekolah', $ctx['idSekolah'])
            )
            ->exists();

        if ($kartuHilang) {
            return back()
                ->withErrors([
                    'rfid_code' => 'Kartu RFID ini berstatus hilang/diblokir.'
                ])
                ->withInput();
        }

        DB::transaction(function () use ($siswa, $rfidCode, $ctx, $hasSchoolFilter) {

            $kodeLama = $siswa->rfid_code;

            // Lepaskan status aktif kartu lama
            if ($kodeLama && $kodeLama !== $rfidCode) {
                DB::table('kartu_rfid')
                    ->where('rfid_code', $kodeLama)
                    ->where('status_kartu', 'aktif')
                    ->when(
                        $hasSchoolFilter,
                        fn($q) => $q->where('id_sekolah', $ctx['idSekolah'])
                    )
                    ->update([
                        'status_kartu' => 'belum_dipasangkan'
                    ]);
            }

            // Perbarui kode RFID siswa
            $siswa->rfid_code = $rfidCode;
            $siswa->save();

            // Periksa kartu pada tabel kartu_rfid
            $kartu = DB::table('kartu_rfid')
                ->where('rfid_code', $rfidCode)
                ->when(
                    $hasSchoolFilter,
                    fn($q) => $q->where('id_sekolah', $ctx['idSekolah'])
                )
                ->first();

            if ($kartu) {
                DB::table('kartu_rfid')
                    ->where('id_kartu', $kartu->id_kartu)
                    ->update([
                        'status_kartu' => 'aktif'
                    ]);
            } else {
                DB::table('kartu_rfid')->insert([
                    'rfid_code' => $rfidCode,
                    'status_kartu' => 'aktif',
                    'id_sekolah' => (int) $siswa->id_sekolah,
                ]);
            }
        });

        return redirect()
            ->route('admin.kartu-rfid')
            ->with('success', 'Kartu RFID berhasil diperbarui.');
    }

    public function simpanRFID(Request $request): RedirectResponse
    {
        $ctx = $this->authContext();
        $hasSchoolFilter = !$ctx['isSuperAdmin'];

        $siswaRule = Rule::exists('siswa', 'id_siswa');
        if ($hasSchoolFilter) {
            $siswaRule = $siswaRule->where('id_sekolah', $ctx['idSekolah']);
        }

        $data = $request->validate([
            'id_siswa' => ['required', 'integer', $siswaRule],
            'rfid_code' => ['required', 'string', 'max:50', Rule::unique('siswa', 'rfid_code')],
        ], [
            'rfid_code.unique' => 'Kode RFID ini sudah dipasangkan ke siswa lain.',
        ]);

        $rfidCode = trim($data['rfid_code']);

        $kartuHilang = DB::table('kartu_rfid')
            ->where('rfid_code', $rfidCode)
            ->where('status_kartu', 'hilang')
            ->exists();

        if ($kartuHilang) {
            return back()
                ->withErrors(['rfid_code' => 'Kartu RFID ini berstatus hilang/diblokir dan tidak dapat digunakan.'])
                ->withInput();
        }

        DB::transaction(function () use ($data, $rfidCode, $ctx, $hasSchoolFilter) {
            $siswa = Siswa::findOrFail($data['id_siswa']);
            $siswa->rfid_code = $rfidCode;
            $siswa->save();

            $idSekolahKartu = $hasSchoolFilter ? $ctx['idSekolah'] : (int) $siswa->id_sekolah;

            $existingKartu = DB::table('kartu_rfid')
                ->where('rfid_code', $rfidCode)
                ->first();

            if ($existingKartu) {
                DB::table('kartu_rfid')
                    ->where('id_kartu', $existingKartu->id_kartu)
                    ->update(['status_kartu' => 'aktif']);
            } elseif ($idSekolahKartu > 0) {
                DB::table('kartu_rfid')->insert([
                    'rfid_code' => $rfidCode,
                    'status_kartu' => 'aktif',
                    'id_sekolah' => $idSekolahKartu,
                ]);
            }
        });

        return back()->with('success', 'Kartu RFID berhasil dipasangkan.');
    }

    public function hapus($id): RedirectResponse
    {
        $ctx = $this->authContext();
        $hasSchoolFilter = !$ctx['isSuperAdmin'];

        $siswa = Siswa::query()
            ->when(
                $hasSchoolFilter,
                fn($q) => $q->where('id_sekolah', $ctx['idSekolah'])
            )
            ->findOrFail($id);

        if (empty($siswa->rfid_code)) {
            return back()->with('error', 'Siswa belum memiliki kartu RFID.');
        }

        DB::transaction(function () use ($siswa, $ctx, $hasSchoolFilter) {

            $kodeLama = $siswa->rfid_code;

            // Hapus hubungan kartu dengan siswa
            $siswa->rfid_code = null;
            $siswa->save();

            // Kembalikan status kartu menjadi belum dipasangkan
            DB::table('kartu_rfid')
                ->where('rfid_code', $kodeLama)
                ->where('status_kartu', 'aktif')
                ->when(
                    $hasSchoolFilter,
                    fn($q) => $q->where('id_sekolah', $ctx['idSekolah'])
                )
                ->update([
                    'status_kartu' => 'belum_dipasangkan'
                ]);
        });

        return redirect()
            ->route('admin.kartu-rfid')
            ->with('success', 'Kartu RFID berhasil dilepas dari siswa.');
    }

    public function nonaktifkan($idKartu)
    {
        $affected = DB::table('kartu_rfid') // sesuaikan nama tabel kartu milikmu
            ->where('id_kartu', $idKartu)
            ->update([
                'status_kartu' => 'hilang',
            ]);

        if ($affected === 0) {
            return redirect()
                ->route('admin.kartu-rfid')
                ->with('error', 'Data kartu RFID tidak ditemukan.');
        }

        return redirect()
            ->route('admin.kartu-rfid')
            ->with('success', 'Kartu RFID berhasil dinonaktifkan (status: hilang/diblokir).');
    }
}
