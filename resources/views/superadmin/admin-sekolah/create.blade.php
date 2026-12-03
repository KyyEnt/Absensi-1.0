@extends('layouts.app_admin')

@section('title', 'Tambah Admin Sekolah')

@section('content')
    <div class="max-w-xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-800">Tambah Admin Sekolah</h1>
                <p class="text-sm text-gray-500">Daftarkan nama sekolah dan buat akun admin sekolah. Detail profil sekolah dapat dilengkapi admin setelah login.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <form action="{{ route('superadmin.admin-sekolah.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="nama_sekolah" class="block text-sm font-medium text-gray-700 mb-1">Nama Sekolah</label>
                    <input type="text" id="nama_sekolah" name="nama_sekolah" value="{{ old('nama_sekolah') }}" required
                        placeholder="Contoh: SMK Negeri 1 Metro"
                        class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama Admin</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                        placeholder="Contoh: Admin SMKN 1"
                        class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required
                        placeholder="admin.smkn1@example.com"
                        class="w-full px-3.5 py-2 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                            class="w-full px-3.5 py-2 pr-16 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                        <button type="button" onclick="togglePassword('password', 'togglePasswordText')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-[#2563EB]">
                            <span id="togglePasswordText">Show</span>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password</label>
                    <div class="relative">
                        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                            class="w-full px-3.5 py-2 pr-16 rounded-lg border border-gray-300 text-sm focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                        <button type="button" onclick="togglePassword('password_confirmation', 'toggleConfirmText')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-[#2563EB]">
                            <span id="toggleConfirmText">Show</span>
                        </button>
                    </div>
                </div>

                <div class="pt-2 flex justify-end gap-3">
                    <a href="{{ route('superadmin.admin-sekolah') }}"
                        class="px-4 py-2 bg-white border border-gray-300 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-medium transition flex items-center gap-2">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan Akun Admin</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePassword(inputId, textId) {
            const input = document.getElementById(inputId);
            const text = document.getElementById(textId);

            if (input.type === 'password') {
                input.type = 'text';
                text.textContent = 'Hide';
            } else {
                input.type = 'password';
                text.textContent = 'Show';
            }
        }
    </script>
@endsection