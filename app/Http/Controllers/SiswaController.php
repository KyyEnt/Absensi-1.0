<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SiswaController extends Controller
{
    /**
     * Helper untuk mengecek role & id_sekolah pengguna yang login.
     */
    private function getAuthContext(): array
    {
        $user = Auth::user();$adminData = null;

        if ($user) {$adminData = DB::table('users')
                ->where('id', $user->id)
                ->orWhere('email', $user->email)
                ->first();
        }

        $role = $user->role ?? ($adminData->role ?? null);
        $isSuperAdmin = in_array($role, ['super_admin', 'superadmin'], true);

        $idSekolah = $adminData->id_sekolah ?? ($user->id_sekolah ?? null);

        return [
            'isSuperAdmin' => $isSuperAdmin,
            'idSekolah'    => $idSekolah,
        ];
    }

    /**
     * Mengambil daftar kode RFID yang tersedia di tabel kartu_rfid.
     * Jika $currentRfid diisi (pada halaman edit), kartu milik siswa saat ini tetap disertakan.
     */
    private function getAvailableRfidList(array $ctx, ?string $currentRfid = null,$targetSchoolId = null)
    {
        $query = DB::table('kartu_rfid')->orderBy('rfid_code', 'asc');

        $effectiveSchoolId = !empty($targetSchoolId)
            ? $targetSchoolId
            : (!$ctx['isSuperAdmin'] ? ($ctx['idSekolah'] ?? 0) : null);

        if (!empty($effectiveSchoolId)) {
            $query->where('id_sekolah',$effectiveSchoolId);
        }

        $query->where(function ($q) use ($currentRfid) {$q->where('status_kartu', 'belum_dipasangkan');

            if (!empty($currentRfid)) {
                $q->orWhere('rfid_code',$currentRfid);
            }
        });

        return $query->select('id_kartu', 'rfid_code', 'status_kartu', 'id_sekolah')->get();
    }

    public function index(Request $request)
    {
        $ctx    =$this->getAuthContext();
        $search =$request->input('search');
        $kelas  =$request->input('kelas');
        $status =$request->input('status');

        // Ambil id_anggota_kelas terakhir per siswa agar tidak menduplikasi baris
        $latestAnggota = DB::table('anggota_kelas')
            ->select('id_siswa', DB::raw('MAX(id_anggota_kelas) as max_id_ak'))
            ->groupBy('id_siswa');

        $query = DB::table('siswa')
            ->leftJoinSub($latestAnggota, 'ak_latest', function ($join) {$join->on('siswa.id_siswa', '=', 'ak_latest.id_siswa');
            })
            ->leftJoin('anggota_kelas', 'ak_latest.max_id_ak', '=', 'anggota_kelas.id_anggota_kelas')
            ->leftJoin('kelas', 'anggota_kelas.id_kelas', '=', 'kelas.id_kelas')
            ->select(
                'siswa.id_siswa',
                'siswa.nis',
                'siswa.nisn',
                'siswa.nama_siswa',
                'siswa.jenis_kelamin',
                'siswa.status_siswa',
                'siswa.rfid_code',
                'kelas.nama_kelas'
            );

        if (!$ctx['isSuperAdmin']) {
            $query->where('siswa.id_sekolah',$ctx['idSekolah'] ?? 0);
        }

        if (!empty($search)) {$query->where(function ($q) use ($search) {
                $q->where('siswa.nama_siswa', 'like', "%{$search}%")
                    ->orWhere('siswa.nis', 'like', "%{$search}%")
                    ->orWhere('siswa.nisn', 'like', "%{$search}%")
                    ->orWhere('siswa.rfid_code', 'like', "%{$search}%");
            });
        }

        if (!empty($kelas)) {
            $query->where('kelas.nama_kelas',$kelas);
        }

        if (!empty($status)) {
            $query->where('siswa.status_siswa',$status);
        }

        $siswa =$query->orderBy('siswa.id_siswa', 'asc')
            ->paginate(10)
            ->withQueryString();

        $kelasQuery = DB::table('kelas')->orderBy('nama_kelas', 'asc');
        if (!$ctx['isSuperAdmin']) {
            $kelasQuery->where('id_sekolah',$ctx['idSekolah'] ?? 0);
        }
        $daftarKelas =$kelasQuery->pluck('nama_kelas');

        return view('admin.siswa.index', compact('siswa', 'daftarKelas', 'search', 'kelas', 'status'));
    }

    public function create()
    {
        $ctx =$this->getAuthContext();

        $kelasQuery   = DB::table('kelas')->orderBy('nama_kelas');
        $jurusanQuery = DB::table('jurusan')->orderBy('nama_jurusan');$sekolahList  = collect();

        if (!$ctx['isSuperAdmin']) {$kelasQuery->where('id_sekolah', $ctx['idSekolah'] ?? 0);$jurusanQuery->where('id_sekolah', $ctx['idSekolah'] ?? 0);
        } else {$sekolahList = DB::table('sekolah')->orderBy('nama_sekolah')->get();
        }

        $kelasList   =$kelasQuery->get();
        $jurusanList =$jurusanQuery->get();
        $ortuList    = DB::table('orang_tua')->orderBy('nama_ortu')->get();$rfidList    = $this->getAvailableRfidList($ctx);

        return view('admin.siswa.create', compact(
            'kelasList',
            'jurusanList',
            'ortuList',
            'sekolahList',
            'rfidList',
            'ctx'
        ));
    }

    public function store(Request $request)
    {
        $ctx =$this->getAuthContext();

        $idSekolah =$ctx['isSuperAdmin']
            ? $request->input('id_sekolah')
            : $ctx['idSekolah'];

        if (empty($idSekolah)) {
            return back()->withErrors(['id_sekolah' => 'Sekolah tidak ditemukan atau belum dipilih.'])->withInput();
        }

        $kelasRule   = Rule::exists('kelas', 'id_kelas');$jurusanRule = Rule::exists('jurusan', 'id_jurusan');

        if (!$ctx['isSuperAdmin']) {
            $kelasRule   =$kelasRule->where('id_sekolah', $idSekolah);$jurusanRule = $jurusanRule->where('id_sekolah',$idSekolah);
        }

        $validated =$request->validate([
            'nis'           => ['required', 'string', 'max:20', Rule::unique('siswa', 'nis')],
            'nisn'          => ['nullable', 'string', 'max:20', Rule::unique('siswa', 'nisn')],
            'nama_siswa'    => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'email'         => ['nullable', 'email', 'max:100'],
            'no_telp'       => ['nullable', 'string', 'max:20'],
            'tgl_lahir'     => ['nullable', 'date'],
            'rfid_code'     => ['nullable', 'string', 'max:50', Rule::unique('siswa', 'rfid_code')],
            'status_siswa'  => ['nullable', 'string', 'max:30'],
            'id_ortu'       => ['nullable', Rule::exists('orang_tua', 'id_ortu')],
            'alamat_siswa'  => ['nullable', 'string'],
            'id_kelas'      => ['nullable', $kelasRule],
            'id_jurusan'    => ['nullable', $jurusanRule],
        ]);

        DB::transaction(function () use ($validated, $idSekolah) {$rfidCode = !empty($validated['rfid_code']) ? trim($validated['rfid_code']) : null;

            $idSiswa = DB::table('siswa')->insertGetId([
                'nis'           => $validated['nis'],
                'nisn'          => $validated['nisn'] ?? null,
                'nama_siswa'    => $validated['nama_siswa'],
                'email'         => $validated['email'] ?? null,
                'tgl_lahir'     => $validated['tgl_lahir'] ?? null,
                'alamat_siswa'  => $validated['alamat_siswa'] ?? null,
                'no_telp'       => $validated['no_telp'] ?? null,
                'status_siswa'  => $validated['status_siswa'] ?? 'Aktif',
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'id_sekolah'    => $idSekolah,
                'id_ortu'       => $validated['id_ortu'] ?? null,
                'rfid_code'     => $rfidCode,
            ]);

            if (!empty($validated['id_kelas'])) {
                DB::table('anggota_kelas')->insert([
                    'id_kelas'   => $validated['id_kelas'],
                    'id_siswa'   => $idSiswa,
                    'id_jurusan' => $validated['id_jurusan'] ?? null,
                    'id_sekolah' => $idSekolah,
                ]);
            }

            if ($rfidCode !== null) {
                DB::table('kartu_rfid')
                    ->where('rfid_code', $rfidCode)
                    ->where('id_sekolah', $idSekolah)
                    ->update(['status_kartu' => 'aktif']);
            }
        });

        return redirect()->route('admin.siswa')->with('success', 'Data siswa berhasil ditambahkan!');
    }

    public function show($id)
    {
        $ctx =$this->getAuthContext();

        $query = DB::table('siswa')
            ->leftJoin('anggota_kelas', 'siswa.id_siswa', '=', 'anggota_kelas.id_siswa')
            ->leftJoin('kelas', 'anggota_kelas.id_kelas', '=', 'kelas.id_kelas')
            ->leftJoin('jurusan', 'anggota_kelas.id_jurusan', '=', 'jurusan.id_jurusan')
            ->leftJoin('guru', 'anggota_kelas.id_guru', '=', 'guru.id_guru')
            ->leftJoin('sekolah', 'siswa.id_sekolah', '=', 'sekolah.id_sekolah')
            ->leftJoin('orang_tua', 'siswa.id_ortu', '=', 'orang_tua.id_ortu')
            ->select(
                'siswa.*',
                'kelas.nama_kelas',
                'jurusan.nama_jurusan',
                'guru.nama_guru',
                'sekolah.nama_sekolah',
                'orang_tua.nama_ortu',
                'orang_tua.no_telp as no_telp_ortu'
            )
            ->where('siswa.id_siswa', $id)
            ->orderByDesc('anggota_kelas.id_anggota_kelas');

        if (!$ctx['isSuperAdmin']) {
            $query->where('siswa.id_sekolah',$ctx['idSekolah'] ?? 0);
        }

        $siswa =$query->first();
        abort_if(!$siswa, 404);

        return view('admin.siswa.show', compact('siswa'));
    }

    public function edit($id)
    {
        $ctx =$this->getAuthContext();

        $query = DB::table('siswa')
            ->leftJoin('anggota_kelas', 'siswa.id_siswa', '=', 'anggota_kelas.id_siswa')
            ->select(
                'siswa.*',
                'anggota_kelas.id_anggota_kelas',
                'anggota_kelas.id_kelas',
                'anggota_kelas.id_jurusan'
            )
            ->where('siswa.id_siswa', $id)
            ->orderByDesc('anggota_kelas.id_anggota_kelas');

        if (!$ctx['isSuperAdmin']) {
            $query->where('siswa.id_sekolah',$ctx['idSekolah'] ?? 0);
        }

        $siswa =$query->first();
        abort_if(!$siswa, 404);

        $kelasQuery   = DB::table('kelas')->orderBy('nama_kelas');
        $jurusanQuery = DB::table('jurusan')->orderBy('nama_jurusan');$sekolahList  = collect();

        if (!$ctx['isSuperAdmin']) {$kelasQuery->where('id_sekolah', $ctx['idSekolah'] ?? 0);$jurusanQuery->where('id_sekolah', $ctx['idSekolah'] ?? 0);
        } else {$sekolahList = DB::table('sekolah')->orderBy('nama_sekolah')->get();
        }

        $kelasList   =$kelasQuery->get();
        $jurusanList =$jurusanQuery->get();
        $ortuList    = DB::table('orang_tua')->orderBy('nama_ortu')->get();$rfidList    = $this->getAvailableRfidList($ctx, $siswa->rfid_code,$siswa->id_sekolah);

        return view('admin.siswa.edit', compact(
            'siswa',
            'kelasList',
            'jurusanList',
            'ortuList',
            'sekolahList',
            'rfidList',
            'ctx'
        ));
    }

    public function update(Request $request,$id)
    {
        $ctx =$this->getAuthContext();

        $siswaQuery = DB::table('siswa')->where('id_siswa',$id);
        if (!$ctx['isSuperAdmin']) {
            $siswaQuery->where('id_sekolah',$ctx['idSekolah'] ?? 0);
        }

        $existingSiswa =$siswaQuery->first();
        abort_if(!$existingSiswa, 404);

        $idSekolah =$ctx['isSuperAdmin']
            ? ($request->input('id_sekolah') ?? $existingSiswa->id_sekolah)
            : $existingSiswa->id_sekolah;

        $kelasRule   = Rule::exists('kelas', 'id_kelas');$jurusanRule = Rule::exists('jurusan', 'id_jurusan');

        if (!$ctx['isSuperAdmin']) {
            $kelasRule   =$kelasRule->where('id_sekolah', $idSekolah);$jurusanRule = $jurusanRule->where('id_sekolah',$idSekolah);
        }

        $validated =$request->validate([
            'nis'           => ['required', 'string', 'max:20', Rule::unique('siswa', 'nis')->ignore($id, 'id_siswa')],
            'nisn'          => ['nullable', 'string', 'max:20', Rule::unique('siswa', 'nisn')->ignore($id, 'id_siswa')],
            'nama_siswa'    => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'email'         => ['nullable', 'email', 'max:100'],
            'no_telp'       => ['nullable', 'string', 'max:20'],
            'tgl_lahir'     => ['nullable', 'date'],
            'rfid_code'     => ['nullable', 'string', 'max:50', Rule::unique('siswa', 'rfid_code')->ignore($id, 'id_siswa')],
            'status_siswa'  => ['nullable', 'string', 'max:30'],
            'id_ortu'       => ['nullable', Rule::exists('orang_tua', 'id_ortu')],
            'alamat_siswa'  => ['nullable', 'string'],
            'id_kelas'      => ['nullable', $kelasRule],
            'id_jurusan'    => ['nullable', $jurusanRule],
        ]);

        DB::transaction(function () use ($validated, $id,$idSekolah, $existingSiswa) {$newRfid = !empty($validated['rfid_code']) ? trim($validated['rfid_code']) : null;
            $oldRfid =$existingSiswa->rfid_code;

            DB::table('siswa')->where('id_siswa', $id)->update([
                'nis'           => $validated['nis'],
                'nisn'          => $validated['nisn'] ?? null,
                'nama_siswa'    => $validated['nama_siswa'],
                'email'         => $validated['email'] ?? null,
                'tgl_lahir'     => $validated['tgl_lahir'] ?? null,
                'alamat_siswa'  => $validated['alamat_siswa'] ?? null,
                'no_telp'       => $validated['no_telp'] ?? null,
                'status_siswa'  => $validated['status_siswa'] ?? 'Aktif',
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'id_sekolah'    => $idSekolah,
                'id_ortu'       => $validated['id_ortu'] ?? null,
                'rfid_code'     => $newRfid,
            ]);

            if ($oldRfid && $oldRfid !==$newRfid) {
                DB::table('kartu_rfid')
                    ->where('rfid_code', $oldRfid)
                    ->where('status_kartu', 'aktif')
                    ->update(['status_kartu' => 'belum_dipasangkan']);
            }

            if ($newRfid) {
                DB::table('kartu_rfid')
                    ->where('rfid_code', $newRfid)
                    ->update(['status_kartu' => 'aktif']);
            }

            $anggota = DB::table('anggota_kelas')
                ->where('id_siswa', $id)
                ->orderByDesc('id_anggota_kelas')
                ->first();

            if (!empty($validated['id_kelas'])) {
                if ($anggota) {
                    DB::table('anggota_kelas')
                        ->where('id_anggota_kelas', $anggota->id_anggota_kelas)
                        ->update([
                            'id_kelas'   => $validated['id_kelas'],
                            'id_jurusan' => $validated['id_jurusan'] ?? null,
                            'id_sekolah' => $idSekolah,
                        ]);
                } else {
                    DB::table('anggota_kelas')->insert([
                        'id_kelas'   => $validated['id_kelas'],
                        'id_siswa'   => $id,
                        'id_jurusan' => $validated['id_jurusan'] ?? null,
                        'id_sekolah' => $idSekolah,
                    ]);
                }
            } elseif ($anggota) {
                DB::table('anggota_kelas')->where('id_anggota_kelas', $anggota->id_anggota_kelas)->delete();
            }
        });

        return redirect()->route('admin.siswa')->with('success', 'Data siswa berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $ctx =$this->getAuthContext();

        $query = DB::table('siswa')->where('id_siswa',$id);
        if (!$ctx['isSuperAdmin']) {
            $query->where('id_sekolah',$ctx['idSekolah'] ?? 0);
        }

        $siswa =$query->first();
        abort_if(!$siswa, 404);

        DB::transaction(function () use ($siswa,$id) {
            if (!empty($siswa->rfid_code)) {
                DB::table('kartu_rfid')
                    ->where('rfid_code', $siswa->rfid_code)
                    ->where('status_kartu', 'aktif')
                    ->update(['status_kartu' => 'belum_dipasangkan']);
            }

            DB::table('siswa')->where('id_siswa', $id)->delete();
        });

        return redirect()->route('admin.siswa')->with('success', 'Data siswa berhasil dihapus!');
    }
}