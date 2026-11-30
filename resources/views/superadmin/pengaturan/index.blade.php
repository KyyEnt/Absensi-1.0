@extends('layouts.app_admin')

@section('title', 'Pengaturan')

@section('content')
    @php
        $label = 'block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5';
        $input = fn (string $nama) => 'w-full px-3.5 py-2.5 border rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#2563EB]/40 focus:border-[#2563EB] transition '
            .($errors->has($nama) ? 'border-red-400' : 'border-gray-300');
        $bantuan = 'text-xs text-gray-400 mt-1.5';
        $judulBagian = 'text-sm font-semibold text-gray-800';
    @endphp

    <div class="max-w-5xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900">Pengaturan</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola kontak, akun superadmin, dan cadangan data.</p>
        </div>

        @if (session('success'))
            <div class="mb-6 p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm flex items-start gap-2">
                <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                <div class="flex items-center gap-2 font-medium mb-2">
                    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                    <span>Perubahan belum disimpan. Periksa isian berikut:</span>
                </div>
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="space-y-6">

            <!-- Card Pengaturan Umum -->
            <form action="{{ route('superadmin.pengaturan.umum') }}" method="POST" class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                @csrf
                @method('PUT')

                <div class="px-6 py-5 border-b border-gray-100 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center shrink-0">
                        <i data-lucide="sliders-horizontal" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">Pengaturan Umum</h2>
                        <p class="text-xs text-gray-500">Kontak dan email sistem yang berlaku untuk seluruh aplikasi.</p>
                    </div>
                </div>

                <div class="p-6 space-y-8">

                    <!-- Kontak -->
                    <section>
                        <div class="flex items-center gap-2 mb-4">
                            <i data-lucide="phone" class="w-4 h-4 text-gray-400"></i>
                            <h3 class="{{ $judulBagian }}">Kontak</h3>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="telepon" class="{{ $label }}">Nomor Telepon</label>
                                <input id="telepon" type="text" name="telepon" value="{{ old('telepon', $pengaturanUmum['telepon']) }}" inputmode="tel" placeholder="Contoh: 0725 123456" class="{{ $input('telepon') }}">
                            </div>
                            <div>
                                <label for="email_kontak" class="{{ $label }}">Email Kontak</label>
                                <input id="email_kontak" type="email" name="email_kontak" value="{{ old('email_kontak', $pengaturanUmum['email_kontak']) }}" placeholder="info@sekolah.sch.id" class="{{ $input('email_kontak') }}">
                                <p class="{{ $bantuan }}">Alamat email yang boleh dihubungi publik.</p>
                            </div>
                            <div class="md:col-span-2">
                                <label for="alamat" class="{{ $label }}">Alamat</label>
                                <textarea id="alamat" name="alamat" rows="2" maxlength="255" placeholder="Jalan, kelurahan, kecamatan, kota" class="{{ $input('alamat') }} resize-none">{{ old('alamat', $pengaturanUmum['alamat']) }}</textarea>
                            </div>
                            <div class="md:col-span-2">
                                <label for="email_notifikasi" class="{{ $label }}">Email Notifikasi</label>
                                <input id="email_notifikasi" type="email" name="email_notifikasi" value="{{ old('email_notifikasi', $pengaturanUmum['email_notifikasi']) }}" class="{{ $input('email_notifikasi') }}">
                                <p class="{{ $bantuan }}">Alamat pengirim untuk email otomatis dari sistem (misalnya no-reply).</p>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 bg-[#2563EB] text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>

            <!-- Akun Super Admin -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- Card Profil Super Admin -->
                <form action="{{ route('superadmin.pengaturan.profil') }}" method="POST" class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
                    @csrf
                    @method('PUT')

                    <div class="px-6 py-5 border-b border-gray-100 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center shrink-0">
                            <i data-lucide="user-round" class="w-5 h-5"></i>
                        </div>
                        <h2 class="text-lg font-semibold text-gray-800">Profil Super Admin</h2>
                    </div>

                    <div class="p-6 space-y-4 flex-1">
                        <div>
                            <label for="name" class="{{ $label }}">Nama</label>
                            <input id="name" type="text" name="name" value="{{ old('name', auth()->user()->name) }}" class="{{ $input('name') }}">
                        </div>
                        <div>
                            <label for="email" class="{{ $label }}">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" class="{{ $input('email') }}">
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 bg-[#2563EB] text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                            Simpan Profil
                        </button>
                    </div>
                </form>

                <!-- Card Ganti Password -->
                <form action="{{ route('superadmin.pengaturan.password') }}" method="POST" class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
                    @csrf
                    @method('PUT')

                    <div class="px-6 py-5 border-b border-gray-100 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center shrink-0">
                            <i data-lucide="key-round" class="w-5 h-5"></i>
                        </div>
                        <h2 class="text-lg font-semibold text-gray-800">Ganti Password</h2>
                    </div>

                    <div class="p-6 space-y-4 flex-1">
                        <div>
                            <label for="password_lama" class="{{ $label }}">Password Lama</label>
                            <input id="password_lama" type="password" name="password_lama" autocomplete="current-password" class="{{ $input('password_lama') }}">
                        </div>
                        <div>
                            <label for="password" class="{{ $label }}">Password Baru</label>
                            <input id="password" type="password" name="password" autocomplete="new-password" class="{{ $input('password') }}">
                            <p class="{{ $bantuan }}">Minimal 8 karakter.</p>
                        </div>
                        <div>
                            <label for="password_confirmation" class="{{ $label }}">Konfirmasi Password Baru</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="{{ $input('password_confirmation') }}">
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                            Ganti Password
                        </button>
                    </div>
                </form>
            </div>

        <!-- Card Backup Data -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center shrink-0">
                        <i data-lucide="database-backup" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">Backup Data</h2>
                        <p class="text-xs text-gray-500">Salinan seluruh data database dalam format .sql. Tabel sesi, cache, dan antrean tidak ikut dicadangkan.</p>
                    </div>
                </div>
                <form action="{{ route('superadmin.backup.store') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-5 py-2 bg-[#2563EB] text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                        Buat Backup
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3 font-semibold whitespace-nowrap">Nama File</th>
                            <th class="px-6 py-3 font-semibold whitespace-nowrap">Ukuran</th>
                            <th class="px-6 py-3 font-semibold whitespace-nowrap">Dibuat</th>
                            <th class="px-6 py-3 font-semibold text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($daftarBackup as $backup)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-3 font-mono text-xs text-gray-900">{{ $backup['nama'] }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ \Illuminate\Support\Number::fileSize($backup['ukuran']) }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $backup['dibuat']->format('d-m-Y H:i') }}</td>
                                <td class="px-6 py-3">
                                    <div class="flex items-center justify-center gap-3">
                                        <a href="{{ route('superadmin.backup.download', $backup['nama']) }}" class="text-xs uppercase font-medium text-[#2563EB] hover:underline">Unduh</a>
                                        <form action="{{ route('superadmin.backup.destroy', $backup['nama']) }}" method="POST" onsubmit="return confirm('Hapus backup ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs uppercase font-medium text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-gray-500">Belum ada backup.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        </div>
    </div>
@endsection
