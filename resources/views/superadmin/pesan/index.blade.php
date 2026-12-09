@extends('layouts.app_admin')

@section('title', 'Inbox Pendaftaran')

@section('content')
    <div class="max-w-6xl mx-auto">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Inbox Pendaftaran</h1>
                <p class="text-sm text-gray-500 mt-1">Kelola permintaan akun baru dari halaman register (ACC atau Tolak).</p>
            </div>

            <div class="flex items-center gap-2">
                @foreach (['pending' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'] as $key => $labelTab)
                    <a href="{{ route('superadmin.pesan', ['status' => $key]) }}"
                       class="px-4 py-2 rounded-lg text-sm font-medium border transition {{ $status === $key ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50' }}">
                        {{ $labelTab }}
                        @if ($key === 'pending' && $jumlahPending > 0)
                            <span class="ml-1.5 px-2 py-0.5 text-xs rounded-full {{ $status === 'pending' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">
                                {{ $jumlahPending }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>

        @if (session('success'))
            <div class="mb-6 p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3 font-semibold">Pendaftar</th>
                            <th class="px-6 py-3 font-semibold">Sekolah</th>
                            <th class="px-6 py-3 font-semibold">Kontak</th>
                            <th class="px-6 py-3 font-semibold">Status</th>
                            <th class="px-6 py-3 font-semibold">Waktu Masuk</th>
                            <th class="px-6 py-3 font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($pesanList as $pesan)
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-900">{{ $pesan->nama_lengkap }}</div>
                                    <div class="text-xs text-gray-500">{{ $pesan->email }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-900">{{ $pesan->nama_sekolah }}</div>
                                    <div class="text-xs text-gray-500">NPSN: {{ $pesan->npsn ?: '-' }}</div>
                                    @if ($pesan->alamat_sekolah)
                                        <div class="text-xs text-gray-400 mt-0.5">{{ $pesan->alamat_sekolah }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-600">
                                    {{ $pesan->no_telp ?: '-' }}
                                </td>
                                <td class="px-6 py-4">
                                    @if ($pesan->status === 'pending')
                                        <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-amber-100 text-amber-800">Menunggu</span>
                                    @elseif ($pesan->status === 'disetujui')
                                        <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-emerald-100 text-emerald-800">Disetujui</span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800">Ditolak</span>
                                        @if ($pesan->catatan_admin)
                                            <div class="text-xs text-gray-500 mt-1">Catatan: {{ $pesan->catatan_admin }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-500 whitespace-nowrap">
                                    {{ $pesan->created_at?->format('d-m-Y H:i') }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-col items-center gap-2">
                                        @if ($pesan->status === 'pending')
                                            <div class="flex items-center justify-center gap-2">
                                                <form action="{{ route('superadmin.pesan.setujui', $pesan->id_pesan) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="px-3 py-1.5 bg-emerald-600 text-white text-xs font-medium rounded-lg hover:bg-emerald-700 transition">
                                                        ACC
                                                    </button>
                                                </form>

                                                <form action="{{ route('superadmin.pesan.tolak', $pesan->id_pesan) }}" method="POST" class="flex items-center gap-1">
                                                    @csrf
                                                    @method('PATCH')                                                      
                                                    <button type="submit"
                                                            class="px-3 py-1.5 bg-red-600 text-white text-xs font-medium rounded-lg hover:bg-red-700 transition">
                                                        Tolak
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                    Tidak ada pesan pendaftaran pada status ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($pesanList->hasPages())
                <div class="px-6 py-4 border-t border-gray-100">
                    {{ $pesanList->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection