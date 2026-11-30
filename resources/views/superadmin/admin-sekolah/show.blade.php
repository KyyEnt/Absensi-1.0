@extends('layouts.app_admin')

@section('title', 'Detail Admin Sekolah')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-800">Detail Admin Sekolah</h1>
                <p class="text-sm text-gray-500">Informasi akun admin dan sekolahnya.</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">
            <div>
                <h2 class="text-sm font-semibold text-gray-800 mb-3 flex items-center gap-2">
                    <i data-lucide="user" class="w-4 h-4 text-[#2563EB]"></i> Akun Admin
                </h2>
                <dl class="grid grid-cols-2 gap-y-4 gap-x-6 text-sm">
                    <div>
                        <dt class="text-gray-500">Nama</dt>
                        <dd class="font-medium">{{ $admin->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Email</dt>
                        <dd class="font-medium">{{ $admin->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Role</dt>
                        <dd class="font-medium">{{ $admin->role }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Dibuat pada</dt>
                        <dd class="font-medium">{{ $admin->created_at?->translatedFormat('d F Y H:i') ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="border-t border-gray-100 pt-6">
                <h2 class="text-sm font-semibold text-gray-800 mb-3 flex items-center gap-2">
                    <i data-lucide="school" class="w-4 h-4 text-[#2563EB]"></i> Sekolah
                </h2>
                @if ($admin->sekolah)
                    <dl class="grid grid-cols-2 gap-y-4 gap-x-6 text-sm">
                        <div>
                            <dt class="text-gray-500">Nama Sekolah</dt>
                            <dd class="font-medium">{{ $admin->sekolah->nama_sekolah }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">NPSN</dt>
                            <dd class="font-medium">{{ $admin->sekolah->npsn ?? '-' }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-gray-500">Alamat</dt>
                            <dd class="font-medium">{{ $admin->sekolah->alamat_sekolah ?? '-' }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="text-sm text-gray-400">Akun ini belum terhubung dengan sekolah.</p>
                @endif
            </div>

            <div class="border-t border-gray-100 pt-6 flex items-center justify-end gap-3">
                <a href="{{ route('superadmin.admin-sekolah') }}"
                    class="px-4 py-2 bg-white border border-gray-300 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50">
                    Kembali
                </a>

                <a href="{{ route('superadmin.admin-sekolah.edit', $admin->id) }}"
                    class="px-4 py-2 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-sm font-medium transition flex items-center gap-2">
                    <i data-lucide="pencil" class="w-4 h-4"></i>
                    Edit
                </a>

                <form action="{{ route('superadmin.admin-sekolah.destroy', $admin->id) }}" method="POST"
                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun admin sekolah ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-medium transition flex items-center gap-2">
                        <i data-lucide="trash" class="w-4 h-4"></i>
                        Hapus Akun
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
