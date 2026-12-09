<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Nama Produk')</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Tambahkan Library Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- SweetAlert2 via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap');

        body {
            font-family: 'Inter', system-ui, sans-serif;
        }
    </style>
</head>

<body class="bg-gray-100 text-gray-800">

    <div class="flex h-screen overflow-hidden">

        <!-- SIDEBAR -->
        <aside class="w-64 bg-white border-r border-gray-200 flex flex-col justify-between shrink-0 shadow-sm">
            <div>
                <!-- Logo & Brand -->
                <div class="h-16 flex items-center px-6 border-b border-gray-100 mb-4 gap-3">
                    <div
                        class="w-8 h-8 rounded-lg bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center shrink-0">
                        <i data-lucide="layers" class="w-5 h-5"></i>
                    </div>
                    <span class="font-semibold text-lg tracking-tight">AbsensiRFID</span>
                </div>

                <!-- Navigasi Dinamis dengan routeIs() -->
                <nav class="px-4 space-y-1.5">

                    <!-- Menu Dashboard -->
                    <a href="{{ route('superadmin.dashboard') }}"
                        class="w-full px-4 py-2.5 rounded-lg text-sm font-medium transition border flex items-center justify-between {{ request()->routeIs('superadmin.dashboard*') ? 'bg-[#2563EB]/10 text-[#2563EB] border-[#2563EB]/20' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border-transparent' }}">
                        <div class="flex items-center gap-3">
                            <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                            <span>Dashboard</span>
                        </div>
                        @if (request()->routeIs('superadmin.dashboard*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        @endif
                    </a>

                    <!-- Menu Admin Sekolah -->
                    <a href="{{ route('superadmin.admin-sekolah') }}"
                        class="w-full px-4 py-2.5 rounded-lg text-sm font-medium transition border flex items-center justify-between {{ request()->routeIs('superadmin.admin-sekolah*') ? 'bg-[#2563EB]/10 text-[#2563EB] border-[#2563EB]/20' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border-transparent' }}">
                        <div class="flex items-center gap-3">
                            <i data-lucide="user-cog" class="w-5 h-5"></i>
                            <span>Admin Sekolah</span>
                        </div>
                        @if (request()->routeIs('superadmin.admin-sekolah*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        @endif
                    </a>

                    <!-- Menu Perangkat (Ganti href jika sudah ada routenya) -->
                    <a href="#"
                        class="w-full px-4 py-2.5 rounded-lg text-sm font-medium transition border flex items-center justify-between {{ request()->routeIs('superadmin.perangkat*') ? 'bg-[#2563EB]/10 text-[#2563EB] border-[#2563EB]/20' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border-transparent' }}">
                        <div class="flex items-center gap-3">
                            <i data-lucide="cpu" class="w-5 h-5"></i>
                            <span>Perangkat</span>
                        </div>
                        @if (request()->routeIs('superadmin.perangkat*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        @endif
                    </a>

                    <!-- Menu Langganan -->
                    <a href="{{ route('superadmin.langganan') }}"
                        class="w-full px-4 py-2.5 rounded-lg text-sm font-medium transition border flex items-center justify-between {{ request()->routeIs('superadmin.langganan*') ? 'bg-[#2563EB]/10 text-[#2563EB] border-[#2563EB]/20' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border-transparent' }}">
                        <div class="flex items-center gap-3">
                            <i data-lucide="receipt" class="w-5 h-5"></i>
                            <span>Langganan</span>
                        </div>
                        @if (request()->routeIs('superadmin.langganan*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        @endif
                    </a>

                    <!-- Menu Log Sistem -->
                    <a href="{{ route('superadmin.log') }}"
                        class="w-full px-4 py-2.5 rounded-lg text-sm font-medium transition border flex items-center justify-between {{ request()->routeIs('superadmin.log*') ? 'bg-[#2563EB]/10 text-[#2563EB] border-[#2563EB]/20' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border-transparent' }}">
                        <div class="flex items-center gap-3">
                            <i data-lucide="activity" class="w-5 h-5"></i>
                            <span>Log Sistem</span>
                        </div>
                        @if (request()->routeIs('superadmin.log*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        @endif
                    </a>

                    <!-- Menu Pesan Pendaftaran -->
                     @php
                        $jumlahPesanPending = \App\Models\PesanPendaftaran::where('status', 'pending')->count();
                    @endphp

                    <a href="{{ route('superadmin.pesan') }}"
                    class="w-full px-4 py-2.5 rounded-lg text-sm font-medium transition border flex items-center justify-between {{ request()->routeIs('superadmin.pesan*') ? 'bg-[#2563EB]/10 text-[#2563EB] border-[#2563EB]/20' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border-transparent' }}">
                        <div class="flex items-center gap-3">
                            <i data-lucide="inbox" class="w-5 h-5"></i>
                            <span>Pesan</span>
                        </div>
                        @if ($jumlahPesanPending > 0)
                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">
                                {{ $jumlahPesanPending }}
                            </span>
                        @elseif (request()->routeIs('superadmin.pesan*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        @endif
                    </a>
                    
                    <!-- Menu Pengaturan -->
                    <a href="{{ route('superadmin.pengaturan') }}"
                        class="w-full px-4 py-2.5 rounded-lg text-sm font-medium transition border flex items-center justify-between {{ request()->routeIs('superadmin.pengaturan*') ? 'bg-[#2563EB]/10 text-[#2563EB] border-[#2563EB]/20' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border-transparent' }}">
                        <div class="flex items-center gap-3">
                            <i data-lucide="settings" class="w-5 h-5"></i>
                            <span>Pengaturan</span>
                        </div>
                        @if (request()->routeIs('superadmin.pengaturan*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        @endif
                    </a>
                </nav>
            </div>

            <!-- Logout -->
            <div class="p-4 border-t border-gray-100 bg-gray-50/50">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf

                    <button type="submit"
                        class="w-full flex items-center justify-center gap-2 px-4 py-2.5 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-red-50 hover:text-red-600 hover:border-red-200 transition duration-200">

                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        LOGOUT

                    </button>
                </form>
            </div>
        </aside>

        <!-- KONTEN UTAMA -->
        <main class="flex-1 overflow-y-auto p-8">
            @yield('content')
        </main>
    </div>

    <!-- Script inisialisasi icon lucide -->
    <script>
        lucide.createIcons();
    </script>

    <!-- Konfirmasi hapus global -->
    <script>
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
    </script>

    @stack('scripts')
</body>

</html>