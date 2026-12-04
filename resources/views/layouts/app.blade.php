<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'AbsensiRFID')</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Tambahkan Library Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- BARU: SweetAlert2 via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #F3F4F6;
            color: #1F2937;
        }
    </style>

    @stack('styles')
</head>

<body class="flex h-screen overflow-hidden">

    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col justify-between">
        <div>
            <!-- Header Logo Aplikasi -->
            <div class="h-16 flex items-center px-6 border-b border-gray-200 gap-2">
                <!-- Icon Logo Aplikasi -->
                <i data-lucide="scan-line" class="w-6 h-6 text-[#2563EB]"></i>
                <span class="text-xl font-bold text-gray-800">Absensi<span class="text-[#2563EB]">RFID</span></span>
            </div>

            <!-- Menu Navigasi -->
            <nav class="p-4 space-y-1.5">
                <a href="{{ route('admin.dashboard') }}"
                    class="flex items-center gap-3 px-4 py-2.5 font-medium rounded-lg transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    Dashboard
                </a>

                <a href="{{ route('admin.absensi') }}"
                    class="flex items-center gap-3 px-4 py-2.5 font-medium rounded-lg transition-colors {{ request()->routeIs('admin.absensi') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <i data-lucide="calendar-check-2" class="w-5 h-5"></i>
                    Absensi
                </a>

                <a href="{{ route('admin.kartu-rfid') }}"
                    class="flex items-center gap-3 px-4 py-2.5 font-medium rounded-lg transition-colors {{ request()->routeIs('admin.kartu-rfid') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <i data-lucide="credit-card" class="w-5 h-5"></i>
                    Kartu RFID
                </a>

                <a href="{{ route('admin.laporan') }}"
                    class="flex items-center gap-3 px-4 py-2.5 font-medium rounded-lg transition-colors {{ request()->routeIs('admin.laporan') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <i data-lucide="file-bar-chart-2" class="w-5 h-5"></i>
                    Laporan
                </a>

                <a href="{{ route('admin.kelas') }}"
                    class="flex items-center gap-3 px-4 py-2.5 font-medium rounded-lg transition-colors {{ request()->routeIs('admin.kelas') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <i data-lucide="school" class="w-5 h-5"></i>
                    Kelas
                </a>

                <a href="{{ route('admin.siswa') }}"
                    class="flex items-center gap-3 px-4 py-2.5 font-medium rounded-lg transition-colors {{ request()->routeIs('admin.siswa') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <i data-lucide="users" class="w-5 h-5"></i>
                    Data Siswa
                </a>
                <a href="{{ route('admin.guru.index') }}"
                    class="flex items-center gap-3 px-4 py-2.5 font-medium rounded-lg transition-colors {{ request()->routeIs('admin.guru.index') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <i data-lucide="user-check" class="w-5 h-5"></i>
                    Data Guru
                </a>
                <a href="{{ route('admin.izin.index') }}"
                    class="flex items-center gap-3 px-4 py-2.5 font-medium rounded-lg transition-colors {{ request()->routeIs('admin.izin.index') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                    Izin
                </a>

            </nav>
        </div>

        <!-- Bagian Bawah (Info Sekolah & Logout) -->
        <div class="p-4 border-t border-gray-200 bg-gray-50/50">

            <!-- Kotak Info Sekolah -->
            @php
                $user = Auth::user();
                $sekolah =
                    $user && $user->id_sekolah
                        ? \Illuminate\Support\Facades\DB::table('sekolah')
                            ->where('id_sekolah', $user->id_sekolah)
                            ->first()
                        : null;

                $namaSekolah = $sekolah?->nama_sekolah ?? 'Belum Terhubung Sekolah';
                $rawLogo = trim((string) ($sekolah?->logo ?? ''));
                $logoUrl =
                    $rawLogo !== ''
                        ? (\Illuminate\Support\Str::startsWith($rawLogo, ['http://', 'https://', '/'])
                            ? $rawLogo
                            : asset('storage/' . ltrim($rawLogo, '/')))
                        : null;
            @endphp

            <a href="{{ route('admin.profil-sekolah') }}"
                class="mb-3 flex items-center p-3 bg-white border border-gray-200 rounded-lg shadow-sm hover:border-[#2563EB] hover:bg-blue-50/30 transition group">
                <!-- Logo / Icon Sekolah -->
                <div
                    class="w-10 h-10 rounded-md bg-[#2563EB]/10 text-[#2563EB] group-hover:bg-[#2563EB] group-hover:text-white transition flex items-center justify-center shrink-0 overflow-hidden">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Logo {{ $namaSekolah }}"
                            class="w-full h-full object-contain p-1"
                            onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                        <i data-lucide="graduation-cap" class="w-5 h-5 hidden"></i>
                    @else
                        <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                    @endif
                </div>

                <!-- Nama Sekolah -->
                <div class="ml-3 overflow-hidden">
                    <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Sekolah</p>
                    <p class="text-sm font-semibold text-gray-800 group-hover:text-[#2563EB] transition truncate"
                        title="{{ $namaSekolah }}">
                        {{ $namaSekolah }}
                    </p>
                </div>
            </a>

            <!-- Tombol Logout -->
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                    class="w-full flex items-center justify-center gap-2 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-red-50 hover:text-red-600 hover:border-red-200 transition duration-200">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    Logout
                </button>
            </form>
        </div>
    </aside>
    <main class="flex-1 overflow-y-auto p-8">
        @yield('content')
    </main>

    @stack('scripts')

    <!-- Script inisialisasi icon lucide -->
    <script>
        lucide.createIcons();
    </script>

    <!-- Konfirmasi hapus global -->
    {{-- <script>
        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        document.addEventListener('submit', function(e) {
            const form = e.target;

            if (!form.matches('[data-confirm-delete]')) return;

            e.preventDefault();

            const item = form.dataset.item ?
                '<b>' + escapeHtml(form.dataset.item) + '</b>' :
                '';

            const message = escapeHtml(
                form.dataset.text || 'Data yang dihapus tidak bisa dikembalikan.'
            ).replace(':item', item);

            Swal.fire({
                title: form.dataset.title || 'Yakin hapus data?',
                html: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script> --}}

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Konfirmasi hapus untuk semua form yang punya atribut data-confirm-delete
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (!form.matches('[data-confirm-delete]')) return;

            e.preventDefault();

            const item = form.dataset.item || '';
            const title = form.dataset.title || 'Hapus data';
            const text = (form.dataset.text || 'Data :item akan dihapus').replace(':item', item);

            Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#DC2626',
                reverseButtons: true
            }).then(function(result) {
                if (result.isConfirmed) form.submit();
            });
        });
    </script>

    @if (session('success'))
        <script>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: @json(session('success')),
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        </script>
    @endif

    @stack('scripts')
</body>

</html>
