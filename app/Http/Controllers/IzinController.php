<?php

namespace App\Http\Controllers;

use App\Models\Izin;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class IzinController extends Controller
{
    private const JENIS_IZIN = ['Sakit', 'Izin', 'Dispensasi', 'Alpha'];
    private const STATUS_IZIN = ['Pending', 'Disetujui', 'Ditolak'];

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

    public function index(Request $request): View
    {
        $ctx = $this->authContext();
        $hasSchoolFilter = ! $ctx['isSuperAdmin'];

        $filters = $request->validate([
            'search'      => ['nullable', 'string', 'max:100'],
            'status_izin' => ['nullable', Rule::in(self::STATUS_IZIN)],
            'jenis_izin'  => ['nullable', Rule::in(self::JENIS_IZIN)],
            'id_kelas'    => ['nullable', 'integer'],
        ]);

        $baseQuery = DB::table('izin as i')
            ->join('anggota_kelas as ak', 'i.id_anggota_kelas', '=', 'ak.id_anggota_kelas')
            ->join('siswa as s', 'ak.id_siswa', '=', 's.id_siswa')
            ->leftJoin('kelas as k', 'ak.id_kelas', '=', 'k.id_kelas')
            ->leftJoin('jurusan as j', 'ak.id_jurusan', '=', 'j.id_jurusan')
            ->when($hasSchoolFilter, fn($q) => $q->where('ak.id_sekolah', $ctx['idSekolah']));

        $ringkasan = [
            'pending'   => (clone $baseQuery)->where('i.status_izin', 'Pending')->count(),
            'disetujui' => (clone $baseQuery)->where('i.status_izin', 'Disetujui')->count(),
            'ditolak'   => (clone $baseQuery)->where('i.status_izin', 'Ditolak')->count(),
        ];

        $query = (clone $baseQuery)->select(
            'i.id_izin',
            'i.id_anggota_kelas',
            'i.tanggal_pengajuan',
            'i.tanggal_mulai',
            'i.tanggal_selesai',
            'i.jenis_izin',
            'i.status_izin',
            'i.catatan',
            'i.bukti_dokumen',
            'i.disetujui_oleh',
            'i.tgl_disetujui',
            's.nis',
            's.nama_siswa',
            'k.nama_kelas',
            'j.nama_jurusan'
        );

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('s.nama_siswa', 'like', "%{$search}%")
                    ->orWhere('s.nis', 'like', "%{$search}%")
                    ->orWhere('i.catatan', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['status_izin'])) {
            $query->where('i.status_izin', $filters['status_izin']);
        }

        if (! empty($filters['jenis_izin'])) {
            $query->where('i.jenis_izin', $filters['jenis_izin']);
        }

        if (! empty($filters['id_kelas'])) {
            $query->where('ak.id_kelas', (int) $filters['id_kelas']);
        }

        $izinList = $query
            ->orderByRaw("CASE WHEN i.status_izin = 'Pending' THEN 0 WHEN i.status_izin = 'Disetujui' THEN 1 ELSE 2 END")
            ->orderByDesc('i.tanggal_mulai')
            ->orderByDesc('i.id_izin')
            ->paginate(10)
            ->withQueryString();

        $anggotaKelasList = DB::table('anggota_kelas as ak')
            ->join('siswa as s', 'ak.id_siswa', '=', 's.id_siswa')
            ->leftJoin('kelas as k', 'ak.id_kelas', '=', 'k.id_kelas')
            ->when($hasSchoolFilter, fn($q) => $q->where('ak.id_sekolah', $ctx['idSekolah']))
            ->where('s.status_siswa', 'Aktif')
            ->select('ak.id_anggota_kelas', 's.nis', 's.nama_siswa', 'k.nama_kelas')
            ->orderBy('k.nama_kelas')
            ->orderBy('s.nama_siswa')
            ->get();

        $kelasList = DB::table('kelas')
            ->when($hasSchoolFilter, fn($q) => $q->where('id_sekolah', $ctx['idSekolah']))
            ->orderBy('nama_kelas')
            ->get(['id_kelas', 'nama_kelas']);

        return view('admin.izin.index', [
            'izinList'         => $izinList,
            'anggotaKelasList' => $anggotaKelasList,
            'kelasList'        => $kelasList,
            'ringkasan'        => $ringkasan,
            'filters'          => $filters,
            'jenisList'        => self::JENIS_IZIN,
            'statusList'       => self::STATUS_IZIN,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $ctx = $this->authContext();
        $hasSchoolFilter = ! $ctx['isSuperAdmin'];

        $anggotaRule = Rule::exists('anggota_kelas', 'id_anggota_kelas');
        if ($hasSchoolFilter) {
            $anggotaRule = $anggotaRule->where('id_sekolah', $ctx['idSekolah']);
        }

        $validated = $request->validate([
            'id_anggota_kelas' => ['required', 'integer', $anggotaRule],
            'jenis_izin'       => ['required', Rule::in(self::JENIS_IZIN)],
            'tanggal_mulai'    => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai'  => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'catatan'          => ['nullable', 'string', 'max:1000'],
            'bukti_dokumen'    => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $buktiPath = null;
        if ($request->hasFile('bukti_dokumen')) {
            $buktiPath = $request->file('bukti_dokumen')->store('bukti-izin', 'public');
        }

        $adminId = Auth::id();

        Izin::create([
            'id_anggota_kelas'  => (int) $validated['id_anggota_kelas'],
            'tanggal_pengajuan' => Carbon::now()->toDateTimeString(),
            'tanggal_mulai'     => $validated['tanggal_mulai'],
            'tanggal_selesai'   => $validated['tanggal_selesai'],
            'jenis_izin'        => $validated['jenis_izin'],
            'status_izin'       => 'Disetujui',
            'catatan'           => ! empty($validated['catatan']) ? trim($validated['catatan']) : null,
            'bukti_dokumen'     => $buktiPath,
            'disetujui_oleh'    => $adminId ? (int) $adminId : null,
            'tgl_disetujui'     => Carbon::now()->toDateTimeString(),
        ]);

        return redirect()
            ->route('admin.izin.index')
            ->with('success', 'Data perizinan siswa berhasil disimpan.');
    }

    public function edit($id)
    {
        // Jika menggunakan Model Izin dengan primary key 'id_izin'
        $izin = Izin::where('id_izin', $id)->firstOrFail();

        // Sesuaikan query daftar siswa & kelas dengan struktur tabel/relasi milikmu
        $anggotaKelasList = DB::table('anggota_kelas')
            ->join('siswa', 'anggota_kelas.id_siswa', '=', 'siswa.id_siswa')
            ->leftJoin('kelas', 'anggota_kelas.id_kelas', '=', 'kelas.id_kelas')
            ->select(
                'anggota_kelas.id_anggota_kelas',
                'siswa.nama_siswa',
                'siswa.nis',
                'kelas.nama_kelas'
            )
            ->orderBy('siswa.nama_siswa')
            ->get();

        $jenisList = ['Sakit', 'Izin', 'Dispensasi', 'Alpha'];
        $statusList = ['Pending', 'Disetujui', 'Ditolak'];

        return view('admin.izin.edit', compact(
            'izin',
            'anggotaKelasList',
            'jenisList',
            'statusList'
        ));
    }

    public function update(Request $request, $id)
    {
        $izin = Izin::where('id_izin', $id)->firstOrFail();

        $jenisList = ['Sakit', 'Izin', 'Dispensasi', 'Alpha'];
        $statusList = ['Pending', 'Disetujui', 'Ditolak'];

        $validated = $request->validate([
            'id_anggota_kelas' => ['required'],
            'jenis_izin'       => ['required', Rule::in($jenisList)],
            'tanggal_mulai'    => ['required', 'date'],
            'tanggal_selesai'  => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status_izin'      => ['nullable', Rule::in($statusList)],
            'catatan'          => ['nullable', 'string', 'max:1000'],
            'bukti_dokumen'    => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        // Tangani upload bukti dokumen baru jika ada
        if ($request->hasFile('bukti_dokumen')) {
            if (!empty($izin->bukti_dokumen) && Storage::disk('public')->exists($izin->bukti_dokumen)) {
                Storage::disk('public')->delete($izin->bukti_dokumen);
            }

            $validated['bukti_dokumen'] = $request->file('bukti_dokumen')->store('bukti-izin', 'public');
        }

        $izin->update([
            'id_anggota_kelas' => $validated['id_anggota_kelas'],
            'jenis_izin'       => $validated['jenis_izin'],
            'tanggal_mulai'    => $validated['tanggal_mulai'],
            'tanggal_selesai'  => $validated['tanggal_selesai'],
            'status_izin'      => $validated['status_izin'] ?? $izin->status_izin,
            'catatan'          => $validated['catatan'] ?? null,
            'bukti_dokumen'    => $validated['bukti_dokumen'] ?? $izin->bukti_dokumen,
        ]);

        return redirect()
            ->route('admin.izin.index')
            ->with('success', 'Data perizinan siswa berhasil diperbarui.');
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->authContext();
        $hasSchoolFilter = ! $ctx['isSuperAdmin'];

        $validated = $request->validate([
            'status_izin' => ['required', Rule::in(self::STATUS_IZIN)],
        ]);

        $izin = Izin::query()
            ->when($hasSchoolFilter, function ($q) use ($ctx) {
                $q->whereExists(function ($sub) use ($ctx) {
                    $sub->selectRaw('1')
                        ->from('anggota_kelas as ak')
                        ->whereColumn('ak.id_anggota_kelas', 'izin.id_anggota_kelas')
                        ->where('ak.id_sekolah', $ctx['idSekolah']);
                });
            })
            ->where('id_izin', $id)
            ->firstOrFail();

        $izin->status_izin = $validated['status_izin'];

        if (in_array($validated['status_izin'], ['Disetujui', 'Ditolak'], true)) {
            $izin->disetujui_oleh = Auth::id() ? (int) Auth::id() : null;
            $izin->tgl_disetujui = Carbon::now()->toDateTimeString();
        } else {
            $izin->disetujui_oleh = null;
            $izin->tgl_disetujui = null;
        }

        $izin->save();

        return redirect()
            ->route('admin.izin.index')
            ->with('success', "Status perizinan diperbarui menjadi {$validated['status_izin']}.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $ctx = $this->authContext();
        $hasSchoolFilter = ! $ctx['isSuperAdmin'];

        $izin = Izin::query()
            ->when($hasSchoolFilter, function ($q) use ($ctx) {
                $q->whereExists(function ($sub) use ($ctx) {
                    $sub->selectRaw('1')
                        ->from('anggota_kelas as ak')
                        ->whereColumn('ak.id_anggota_kelas', 'izin.id_anggota_kelas')
                        ->where('ak.id_sekolah', $ctx['idSekolah']);
                });
            })
            ->where('id_izin', $id)
            ->firstOrFail();

        $izin->delete();

        return redirect()
            ->route('admin.izin.index')
            ->with('success', 'Data perizinan berhasil dihapus.');
    }
}
