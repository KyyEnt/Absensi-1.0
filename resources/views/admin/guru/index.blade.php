@extends('layouts.app')

@section('title', 'Data Guru & Wali Kelas - AbsensiRFID')

@section('content')
@php
    $bukaModalTambahGuru = $errors->any() && old('_form') === 'tambah_guru';
    $bukaModalWaliKelas = $errors->any() && old('_form') === 'wali_kelas';
@endphp

<div class="max-w-7xl mx-auto w-full space-y-6 pb-8">

    {{-- Header & Tombol Aksi --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 pb-3 border-b border-gray-200">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Data Guru & Wali Kelas</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola profil guru dan tetapkan wali kelas per rombongan belajar.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="bukaModalWaliKelas()"
                    class="inline-flex items-center px-4 py-2 bg-[#16434A] hover:bg-[#103237] text-white text-sm font-medium rounded-lg shadow-sm transition cursor-pointer">
                Tetapkan Wali Kelas
            </button>
            <button type="button" onclick="bukaModalTambahGuru()"
                    class="inline-flex items-center px-4 py-2 bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm transition cursor-pointer">
                + Tambah Guru
            </button>
        </div>
    </div>

    {{-- Notifikasi Sukses --}}
    @if (session('success'))
        <div class="p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm flex items-center justify-between gap-3" id="alertGuru">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="document.getElementById('alertGuru').remove()" class="font-bold text-lg leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- Daftar Error Validasi --}}
    @if ($errors->any())
        <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm" id="alertErrorGuru">
            <div class="flex items-start justify-between gap-3">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" onclick="document.getElementById('alertErrorGuru').remove()" class="font-bold text-lg leading-none cursor-pointer">&times;</button>
            </div>
        </div>
    @endif

    {{-- Tabel Daftar Guru --}}
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 bg-gray-50">
            <form method="GET" action="{{ route('admin.guru.index') }}" class="flex flex-wrap gap-3">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                       placeholder="Cari nama guru / NIP / email..."
                       class="flex-1 min-w-[200px] px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">

                <select name="jenis_kelamin" class="px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    <option value="">Semua Gender</option>
                    <option value="Laki-laki" {{ ($filters['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                    <option value="Perempuan" {{ ($filters['jenis_kelamin'] ?? '') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                </select>

                <button type="submit" class="px-4 py-2 bg-gray-100 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition cursor-pointer">
                    Filter
                </button>

                @if (!empty($filters['search']) || !empty($filters['jenis_kelamin']))
                    <a href="{{ route('admin.guru.index') }}" class="px-3.5 py-2 text-sm text-gray-500 hover:text-gray-800 inline-flex items-center">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 text-xs uppercase">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Guru</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Wali Kelas</th>
                        <th class="px-5 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($guruList as $guru)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-gray-900">{{ $guru->nama_guru }}</p>
                                <p class="text-xs text-gray-500 font-mono">NIP: {{ $guru->nip ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                    {{ $guru->status_guru ?? '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-gray-700">
                                {{ $guru->kelas_binaan ?: '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <button type="button"
                                        onclick='bukaModalEditGuru(@json($guru))'
                                        class="px-2.5 py-1 text-xs border border-gray-300 bg-white text-gray-700 rounded hover:bg-gray-100 transition cursor-pointer">
                                    Edit
                                </button>
                                <form action="{{ route('admin.guru.destroy', $guru->id_guru) }}" method="POST" class="inline"
                                      data-confirm-delete data-title="Hapus Data Guru?" data-item="{{ $guru->nama_guru }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 text-xs border border-red-300 bg-white text-red-600 rounded hover:bg-red-50 transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-gray-500">Belum ada data guru.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-200">
            {{ $guruList->links() }}
        </div>
    </div>
</div>

{{-- Modal Tetapkan Wali Kelas --}}
<div id="modalWaliKelas" class="fixed inset-0 z-50 {{ $bukaModalWaliKelas ? 'flex' : 'hidden' }} items-center justify-center p-4 bg-gray-900/40">
    <div class="w-full max-w-md bg-white rounded-xl shadow-xl border border-gray-200">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h3 class="text-base font-semibold text-gray-900">Tetapkan Wali Kelas</h3>
            <button type="button" onclick="tutupModalWaliKelas()" class="text-gray-400 hover:text-gray-700 text-2xl leading-none cursor-pointer">&times;</button>
        </div>

        <form action="{{ route('admin.guru.wali-kelas') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_form" value="wali_kelas">

            <div>
                <label for="wk_id_kelas" class="block text-sm font-medium text-gray-700 mb-1">Kelas <span class="text-red-500">*</span></label>
                <select id="wk_id_kelas" name="id_kelas" required
                        class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id_kelas }}"
                                data-wali="{{ $k->id_wali_kelas ?? '' }}"
                                {{ old('id_kelas') == $k->id_kelas ? 'selected' : '' }}>
                            {{ $k->nama_kelas }} ({{ $k->nama_wali_kelas ?? 'Belum ada wali kelas' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="wk_id_guru" class="block text-sm font-medium text-gray-700 mb-1">Guru Wali Kelas</label>
                <select id="wk_id_guru" name="id_guru"
                        class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    <option value="">-- Kosongkan Wali Kelas --</option>
                    @foreach ($semuaGuru as $g)
                        <option value="{{ $g->id_guru }}" {{ old('id_guru') == $g->id_guru ? 'selected' : '' }}>
                            {{ $g->nama_guru }} {{ $g->nip ? '(' . $g->nip . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                <button type="button" onclick="tutupModalWaliKelas()" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#16434A] hover:bg-[#103237] text-white text-sm font-medium rounded-lg transition cursor-pointer">
                    Simpan Wali Kelas
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tambah Data Guru --}}
<div id="modalTambahGuru" class="fixed inset-0 z-50 {{ $bukaModalTambahGuru ? 'flex' : 'hidden' }} items-center justify-center p-4 bg-gray-900/40">
    <div class="w-full max-w-md bg-white rounded-xl shadow-xl border border-gray-200 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h3 class="text-base font-semibold text-gray-900">Tambah Data Guru</h3>
            <button type="button" onclick="tutupModalTambahGuru()" class="text-gray-400 hover:text-gray-700 text-2xl leading-none cursor-pointer">&times;</button>
        </div>

        <form action="{{ route('admin.guru.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_form" value="tambah_guru">

            @if ($isSuperAdmin)
                <div>
                    <label for="guru_id_sekolah" class="block text-sm font-medium text-gray-700 mb-1">Sekolah <span class="text-red-500">*</span></label>
                    <select id="guru_id_sekolah" name="id_sekolah" required
                            class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        <option value="">-- Pilih Sekolah --</option>
                        @foreach ($sekolahList as $s)
                            <option value="{{ $s->id_sekolah }}" {{ old('id_sekolah') == $s->id_sekolah ? 'selected' : '' }}>
                                {{ $s->nama_sekolah }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label for="nip" class="block text-sm font-medium text-gray-700 mb-1">NIP</label>
                <input type="text" id="nip" name="nip" value="{{ old('nip') }}" placeholder="Contoh: 198005122006041005"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm font-mono focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <div>
                <label for="nama_guru" class="block text-sm font-medium text-gray-700 mb-1">Nama Guru <span class="text-red-500">*</span></label>
                <input type="text" id="nama_guru" name="nama_guru" value="{{ old('nama_guru') }}" required placeholder="Nama lengkap & gelar"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="jenis_kelamin" class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin <span class="text-red-500">*</span></label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required
                            class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        <option value="Laki-laki" {{ old('jenis_kelamin') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="Perempuan" {{ old('jenis_kelamin') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label for="status_guru" class="block text-sm font-medium text-gray-700 mb-1">Status / Jabatan <span class="text-red-500">*</span></label>
                    <select id="status_guru" name="status_guru" required
                            class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                        <option value="">-- Pilih Status --</option>
                        <option value="PNS" {{ old('status_guru') === 'PNS' ? 'selected' : '' }}>PNS</option>
                        <option value="PPPK" {{ old('status_guru') === 'PPPK' ? 'selected' : '' }}>PPPK</option>
                        <option value="Honorer" {{ old('status_guru') === 'Honorer' ? 'selected' : '' }}>Honorer</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="no_telp" class="block text-sm font-medium text-gray-700 mb-1">No. Telepon</label>
                <input type="text" id="no_telp" name="no_telp" value="{{ old('no_telp') }}" placeholder="08xxxxxxxxxx"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="guru@sekolah.sch.id"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                <button type="button" onclick="tutupModalTambahGuru()" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition cursor-pointer">
                    Simpan Guru
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Guru --}}
<div id="modalEditGuru" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-gray-900/40">
    <div class="w-full max-w-md bg-white rounded-xl shadow-xl border border-gray-200 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h3 class="text-base font-semibold text-gray-900">Edit Data Guru</h3>
            <button type="button" onclick="tutupModalEditGuru()" class="text-gray-400 hover:text-gray-700 text-2xl leading-none cursor-pointer">&times;</button>
        </div>

        <form id="formEditGuru" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">NIP</label>
                <input type="text" id="edit_nip" name="nip"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm font-mono">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Guru <span class="text-red-500">*</span></label>
                <input type="text" id="edit_nama_guru" name="nama_guru" required
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin <span class="text-red-500">*</span></label>
                    <select id="edit_jenis_kelamin" name="jenis_kelamin" required
                            class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status / Jabatan <span class="text-red-500">*</span></label>
                    <select id="edit_status_guru" name="status_guru" required
                            class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="">-- Pilih Status --</option>
                        <option value="PNS">PNS</option>
                        <option value="PPPK">PPPK</option>
                        <option value="Honorer">Honorer</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">No. Telepon</label>
                <input type="text" id="edit_no_telp" name="no_telp"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" id="edit_email" name="email"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg text-sm">
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                <button type="button" onclick="tutupModalEditGuru()" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 bg-[#2563EB] text-white rounded-lg text-sm font-medium hover:bg-blue-700 cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectKelasWk = document.getElementById('wk_id_kelas');
        const selectGuruWk = document.getElementById('wk_id_guru');

        if (selectKelasWk && selectGuruWk) {
            const sinkronWaliKelas = () => {
                const selectedOpt = selectKelasWk.options[selectKelasWk.selectedIndex];
                selectGuruWk.value = selectedOpt ? (selectedOpt.dataset.wali || '') : '';
            };
            selectKelasWk.addEventListener('change', sinkronWaliKelas);
        }

        ['modalWaliKelas', 'modalTambahGuru', 'modalEditGuru'].forEach(function (id) {
            const modal = document.getElementById(id);
            if (!modal) return;
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                ['modalWaliKelas', 'modalTambahGuru', 'modalEditGuru'].forEach(function (id) {
                    const modal = document.getElementById(id);
                    if (modal) {
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                    }
                });
            }
        });
    });

    function bukaModalWaliKelas() {
        const modal = document.getElementById('modalWaliKelas');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModalWaliKelas() {
        const modal = document.getElementById('modalWaliKelas');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function bukaModalTambahGuru() {
        const modal = document.getElementById('modalTambahGuru');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModalTambahGuru() {
        const modal = document.getElementById('modalTambahGuru');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function bukaModalEditGuru(guru) {
        const modal = document.getElementById('modalEditGuru');
        const form = document.getElementById('formEditGuru');
        form.action = `/admin/guru/${guru.id_guru}`;

        document.getElementById('edit_nip').value = guru.nip ?? '';
        document.getElementById('edit_nama_guru').value = guru.nama_guru ?? '';
        document.getElementById('edit_jenis_kelamin').value = guru.jenis_kelamin ?? 'Laki-laki';
        document.getElementById('edit_status_guru').value = guru.status_guru ?? '';
        document.getElementById('edit_no_telp').value = guru.no_telp ?? '';
        document.getElementById('edit_email').value = guru.email ?? '';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModalEditGuru() {
        const modal = document.getElementById('modalEditGuru');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endpush