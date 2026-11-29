@extends('layouts.app')

@section('title', 'Edit Siswa - Absensi Sekolah')

@section('content')
    <!-- Area Konten Utama: Judul & Breadcrumb -->
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900 mb-1">Edit Siswa</h1>
        <p class="text-sm text-gray-500 mb-1">Dashboard / Siswa / Edit</p>
        <p class="text-sm text-gray-600">Perbarui data siswa {{ $siswa->nama_siswa ?? '' }}</p>
    </div>

    @if($errors->any())
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Container Utama Card -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <form action="{{ route('admin.siswa.update', $siswa->id_siswa) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="p-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @if(!empty($ctx['isSuperAdmin']))
                        <!-- Sekolah (Khusus Super Admin) -->
                        <div class="md:col-span-2">
                            <label for="id_sekolah" class="block text-sm font-medium text-gray-700 mb-1.5">Sekolah <span class="text-red-500">*</span></label>
                            <select id="id_sekolah" name="id_sekolah" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                                <option value="">Pilih Sekolah</option>
                                @if(isset($sekolahList))
                                    @foreach($sekolahList as $s)
                                        <option value="{{ $s->id_sekolah }}" {{ old('id_sekolah', $siswa->id_sekolah ?? '') == $s->id_sekolah ? 'selected' : '' }}>{{ $s->nama_sekolah }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    @endif

                    <!-- NIS -->
                    <div>
                        <label for="nis" class="block text-sm font-medium text-gray-700 mb-1.5">NIS <span class="text-red-500">*</span></label>
                        <input type="text" id="nis" name="nis" value="{{ old('nis', $siswa->nis ?? '') }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    </div>

                    <!-- NISN -->
                    <div>
                        <label for="nisn" class="block text-sm font-medium text-gray-700 mb-1.5">NISN</label>
                        <input type="text" id="nisn" name="nisn" value="{{ old('nisn', $siswa->nisn ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    </div>

                    <!-- Nama Siswa -->
                    <div>
                        <label for="nama_siswa" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Siswa <span class="text-red-500">*</span></label>
                        <input type="text" id="nama_siswa" name="nama_siswa" value="{{ old('nama_siswa', $siswa->nama_siswa ?? '') }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    </div>

                    <!-- Jenis Kelamin -->
                    <div>
                        <label for="jenis_kelamin" class="block text-sm font-medium text-gray-700 mb-1.5">Jenis Kelamin <span class="text-red-500">*</span></label>
                        <select id="jenis_kelamin" name="jenis_kelamin" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="Laki-laki" {{ old('jenis_kelamin', $siswa->jenis_kelamin ?? '') == 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="Perempuan" {{ old('jenis_kelamin', $siswa->jenis_kelamin ?? '') == 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $siswa->email ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    </div>

                    <!-- No Telepon -->
                    <div>
                        <label for="no_telp" class="block text-sm font-medium text-gray-700 mb-1.5">No. Telepon</label>
                        <input type="text" id="no_telp" name="no_telp" value="{{ old('no_telp', $siswa->no_telp ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    </div>

                    <!-- Tanggal Lahir -->
                    <div>
                        <label for="tgl_lahir" class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Lahir</label>
                        <input type="date" id="tgl_lahir" name="tgl_lahir" value="{{ old('tgl_lahir', $siswa->tgl_lahir ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                    </div>

                    <!-- Kode RFID (Dropdown dari kartu_rfid yang tersedia + kartu milik siswa saat ini) -->
                    <div>
                        @php
                            $selectedRfid = old('rfid_code', $siswa->rfid_code ?? '');
                        @endphp
                        <label for="rfid_code" class="block text-sm font-medium text-gray-700 mb-1.5">Kode RFID</label>
                        <select id="rfid_code" name="rfid_code"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm font-mono bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                            <option value="">-- Belum Dipasangkan / Kosongkan --</option>
                            @if(isset($rfidList))
                                @foreach($rfidList as $rfid)
                                    <option value="{{ $rfid->rfid_code }}" {{ $selectedRfid == $rfid->rfid_code ? 'selected' : '' }}>
                                        {{ $rfid->rfid_code }}
                                        @if(!empty($siswa->rfid_code) && $rfid->rfid_code === $siswa->rfid_code)
                                            (Terpasang)
                                        @endif
                                    </option>
                                @endforeach
                            @endif
                            @if(!empty($selectedRfid) && (!isset($rfidList) || !$rfidList->contains('rfid_code', $selectedRfid)))
                                <option value="{{ $selectedRfid }}" selected>{{ $selectedRfid }}</option>
                            @endif
                        </select>
                    </div>

                    <!-- Kelas -->
                    <div>
                        <label for="id_kelas" class="block text-sm font-medium text-gray-700 mb-1.5">Kelas</label>
                        <select id="id_kelas" name="id_kelas"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                            <option value="">Pilih Kelas</option>
                            @if(isset($kelasList))
                                @foreach($kelasList as $k)
                                    <option value="{{ $k->id_kelas }}" {{ old('id_kelas', $siswa->id_kelas ?? '') == $k->id_kelas ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <!-- Jurusan -->
                    <div>
                        <label for="id_jurusan" class="block text-sm font-medium text-gray-700 mb-1.5">Jurusan</label>
                        <select id="id_jurusan" name="id_jurusan"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                            <option value="">Pilih Jurusan</option>
                            @if(isset($jurusanList))
                                @foreach($jurusanList as $j)
                                    <option value="{{ $j->id_jurusan }}" {{ old('id_jurusan', $siswa->id_jurusan ?? '') == $j->id_jurusan ? 'selected' : '' }}>{{ $j->nama_jurusan }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <!-- Orang Tua / Wali -->
                    <div>
                        <label for="id_ortu" class="block text-sm font-medium text-gray-700 mb-1.5">Orang Tua / Wali</label>
                        <select id="id_ortu" name="id_ortu"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                            <option value="">Pilih Orang Tua / Wali</option>
                            @if(isset($ortuList))
                                @foreach($ortuList as $o)
                                    <option value="{{ $o->id_ortu }}" {{ old('id_ortu', $siswa->id_ortu ?? '') == $o->id_ortu ? 'selected' : '' }}>{{ $o->nama_ortu }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <!-- Status Siswa -->
                    <div>
                        <label for="status_siswa" class="block text-sm font-medium text-gray-700 mb-1.5">Status</label>
                        @php
                            $currentStatus = old('status_siswa', $siswa->status_siswa ?? 'Aktif');
                        @endphp
                        <select id="status_siswa" name="status_siswa"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                            <option value="Aktif" {{ $currentStatus == 'Aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="Nonaktif" {{ $currentStatus == 'Nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                            @if(!empty($currentStatus) && !in_array($currentStatus, ['Aktif', 'Nonaktif']))
                                <option value="{{ $currentStatus }}" selected>{{ $currentStatus }}</option>
                            @endif
                        </select>
                    </div>
                </div>

                <!-- Alamat Siswa -->
                <div>
                    <label for="alamat_siswa" class="block text-sm font-medium text-gray-700 mb-1.5">Alamat Siswa</label>
                    <textarea id="alamat_siswa" name="alamat_siswa" rows="3"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]">{{ old('alamat_siswa', $siswa->alamat_siswa ?? '') }}</textarea>
                </div>
            </div>

            <!-- Footer Aksi -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-end gap-3">
                <a href="{{ route('admin.siswa') }}" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2 bg-[#2563EB] text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection