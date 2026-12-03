@extends('layouts.app_admin')

@section('title', 'Admin Sekolah')

@section('content')
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-gray-800">Admin Sekolah</h1>
                <p class="text-sm text-gray-500">Daftar akun admin sekolah yang terdaftar di sistem.</p>
            </div>
            <a href="{{ route('superadmin.admin-sekolah.create') }}"
                class="px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-medium transition flex items-center gap-2 shrink-0">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Tambah Admin</span>
            </a>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                {{ session('success') }}
            </div>
        @endif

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
            <div class="flex items-center gap-2 mb-4">
                <i data-lucide="users" class="w-5 h-5 text-[#2563EB]"></i>
                <h2 class="text-base font-semibold text-gray-800">Daftar Admin Sekolah</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                        <tr>
                            <th class="px-4 py-3 text-left">Sekolah</th>
                            <th class="px-4 py-3 text-left">Nama Admin</th>
                            <th class="px-4 py-3 text-left">Email</th>
                            <th class="px-4 py-3 text-left">Role</th>
                            <th class="px-4 py-3 text-left">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse ($adminSekolah as $admin)
                            <tr>
                                <td class="px-4 py-3 font-medium">
                                    {{ $admin->nama_sekolah ?? 'ID: ' . $admin->id_sekolah }}
                                </td>
                                <td class="px-4 py-3">{{ $admin->name }}</td>
                                <td class="px-4 py-3">{{ $admin->email }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="px-2.5 py-1 rounded-full text-xs font-medium bg-[#2563EB]/10 text-[#2563EB]">
                                        {{ $admin->role }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('superadmin.admin-sekolah.show', $admin->id) }}"
                                            class="px-3 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-medium transition flex items-center gap-1">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>Detail</span>
                                        </a>
                                        <a href="{{ route('superadmin.admin-sekolah.edit', $admin->id) }}"
                                            class="px-3 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs font-medium transition flex items-center gap-1">
                                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                            <span>Edit</span>
                                        </a>
                                        <form action="{{ route('superadmin.admin-sekolah.destroy', $admin->id) }}"
                                            method="POST" data-confirm-delete data-title="Hapus Admin Sekolah?"
                                            data-item="{{ $admin->name }}" data-text="Admin :item akan dihapus permanen.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-3 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-medium transition flex items-center gap-1">
                                                <i data-lucide="trash" class="w-3.5 h-3.5"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-gray-400">
                                    Belum ada akun admin sekolah.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
