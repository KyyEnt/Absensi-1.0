@extends('layouts.app')

@section('title', 'Edit Siswa')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Edit Data Siswa</h1>
            <p class="text-sm text-gray-500 mt-1">Penempatan kelas dan jurusan dilakukan melalui halaman manajemen kelas.</p>
        </div>
        <a href="{{ route('admin.siswa') }}"
            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">
            Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <p class="font-semibold mb-1">Terdapat kesalahan pada inputan:</p>
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.siswa.update', $siswa->id_siswa) }}" method="POST"
        class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-6">
        @csrf
        @method('PUT')

        @if (!empty($ctx['isSuperAdmin']))
            <div>
                <label for="id_sekolah" class="block text-sm font-medium text-gray-700 mb-1.5">
                    Sekolah <span class="text-red-500">*</span>
                </label>
                <select name="id_sekolah" id="id_sekolah" required
                    class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                    @foreach ($sekolahList as $sekolah)
                        <option value="{{ $sekolah->id_sekolah }}"
                            {{ (string) old('id_sekolah', $siswa->id_sekolah) === (string) $sekolah->id_sekolah ? 'selected' : '' }}>
                            {{ $sekolah->nama_sekolah }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <h2 class="text-base font-semibold text-gray-800 pb-2 mb-4 border-b border-gray-100">Informasi Siswa</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="nis" class="block text-sm font-medium text-gray-700 mb-1.5">
                        NIS <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="nis" id="nis" value="{{ old('nis', $siswa->nis) }}" required
                        class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>

                <div>
                    <label for="nisn" class="block text-sm font-medium text-gray-700 mb-1.5">
                        NISN
                    </label>
                    <input type="text" name="nisn" id="nisn" value="{{ old('nisn', $siswa->nisn) }}"
                        class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>

                <div class="md:col-span-2">
                    <label for="nama_siswa" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Nama Lengkap Siswa <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="nama_siswa" id="nama_siswa" value="{{ old('nama_siswa', $siswa->nama_siswa) }}" required
                        class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>

                <div>
                    <label for="jenis_kelamin" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Jenis Kelamin <span class="text-red-500">*</span>
                    </label>
                    <select name="jenis_kelamin" id="jenis_kelamin" required
                        class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                        <option value="Laki-laki" {{ old('jenis_kelamin', $siswa->jenis_kelamin) === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="Perempuan" {{ old('jenis_kelamin', $siswa->jenis_kelamin) === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label for="tgl_lahir" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Tanggal Lahir
                    </label>
                    <input type="date" name="tgl_lahir" id="tgl_lahir" value="{{ old('tgl_lahir', $siswa->tgl_lahir) }}"
                        class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Email Siswa
                    </label>
                    <input type="email" name="email" id="email" value="{{ old('email', $siswa->email) }}"
                        class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>

                <div>
                    <label for="no_telp" class="block text-sm font-medium text-gray-700 mb-1.5">
                        No. Telepon Siswa
                    </label>
                    <input type="text" name="no_telp" id="no_telp" value="{{ old('no_telp', $siswa->no_telp) }}"
                        class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>

                <div>
                    <label for="status_siswa" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Status Siswa
                    </label>
                    <select name="status_siswa" id="status_siswa"
                        class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                        <option value="Aktif" {{ old('status_siswa', $siswa->status_siswa) === 'Aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="Nonaktif" {{ old('status_siswa', $siswa->status_siswa) === 'Nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div>
                    <label for="rfid_code" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Kartu RFID (Opsional)
                    </label>
                    <select name="rfid_code" id="rfid_code"
                        class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                        <option value="">-- Tidak Dipasangkan --</option>
                        @foreach ($rfidList as $rfid)
                            <option value="{{ $rfid->rfid_code }}" {{ old('rfid_code', $siswa->rfid_code) === $rfid->rfid_code ? 'selected' : '' }}>
                                {{ $rfid->rfid_code }} ({{ $rfid->status_kartu }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="alamat_siswa" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Alamat Siswa
                    </label>
                    <textarea name="alamat_siswa" id="alamat_siswa" rows="2"
                        class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">{{ old('alamat_siswa', $siswa->alamat_siswa) }}</textarea>
                </div>
            </div>
        </div>

        @php
            $modeOrtu = old('mode_ortu', 'pilih');
        @endphp
        <div>
            <h2 class="text-base font-semibold text-gray-800 pb-2 mb-4 border-b border-gray-100">Orang Tua / Wali</h2>

            <div class="flex flex-wrap gap-6 mb-4">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="mode_ortu" value="pilih" {{ $modeOrtu === 'pilih' ? 'checked' : '' }}
                        class="mode-ortu-radio text-blue-600 focus:ring-blue-500">
                    <span class="text-sm font-medium text-gray-700">Pilih Orang Tua yang Sudah Ada</span>
                </label>

                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="mode_ortu" value="baru" {{ $modeOrtu === 'baru' ? 'checked' : '' }}
                        class="mode-ortu-radio text-blue-600 focus:ring-blue-500">
                    <span class="text-sm font-medium text-gray-700">Input Orang Tua / Wali Baru</span>
                </label>
            </div>

            <div id="panel-ortu-pilih" class="{{ $modeOrtu === 'pilih' ? '' : 'hidden' }}">
                <label for="id_ortu" class="block text-sm font-medium text-gray-700 mb-1.5">
                    Pilih Orang Tua / Wali
                </label>
                <select name="id_ortu" id="id_ortu"
                    class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                    <option value="">-- Pilih Orang Tua / Wali --</option>
                    @foreach ($ortuList as $ortu)
                        <option value="{{ $ortu->id_ortu }}"
                            {{ (string) old('id_ortu', $siswa->id_ortu) === (string) $ortu->id_ortu ? 'selected' : '' }}>
                            {{ $ortu->nama_ortu }}{{ $ortu->no_telp ? ' (' . $ortu->no_telp . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="panel-ortu-baru"
                class="{{ $modeOrtu === 'baru' ? '' : 'hidden' }} grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-lg bg-gray-50 border border-gray-200">
                <div>
                    <label for="nama_ortu" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Nama Orang Tua / Wali <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="nama_ortu" id="nama_ortu" value="{{ old('nama_ortu') }}"
                        class="w-full px-3.5 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>

                <div>
                    <label for="no_telp_ortu" class="block text-sm font-medium text-gray-700 mb-1.5">
                        No. Telepon Orang Tua / Wali
                    </label>
                    <input type="text" name="no_telp_ortu" id="no_telp_ortu" value="{{ old('no_telp_ortu') }}"
                        class="w-full px-3.5 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>

                <div>
                    <label for="email_ortu" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Email Orang Tua / Wali
                    </label>
                    <input type="email" name="email_ortu" id="email_ortu" value="{{ old('email_ortu') }}"
                        class="w-full px-3.5 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>

                <div class="md:col-span-2">
                    <label for="alamat_ortu" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Alamat Orang Tua / Wali
                    </label>
                    <textarea name="alamat_ortu" id="alamat_ortu" rows="2"
                        class="w-full px-3.5 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">{{ old('alamat_ortu') }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
            <a href="{{ route('admin.siswa') }}"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                Batal
            </a>
            <button type="submit"
                class="px-5 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const radios = document.querySelectorAll('.mode-ortu-radio');
    const panelPilih = document.getElementById('panel-ortu-pilih');
    const panelBaru = document.getElementById('panel-ortu-baru');

    function toggleOrtuPanel() {
        const selected = document.querySelector('.mode-ortu-radio:checked');
        const mode = selected ? selected.value : 'pilih';

        if (mode === 'baru') {
            panelBaru.classList.remove('hidden');
            panelPilih.classList.add('hidden');
        } else {
            panelPilih.classList.remove('hidden');
            panelBaru.classList.add('hidden');
        }
    }

    radios.forEach(radio => radio.addEventListener('change', toggleOrtuPanel));
    toggleOrtuPanel();
});
</script>
@endpush