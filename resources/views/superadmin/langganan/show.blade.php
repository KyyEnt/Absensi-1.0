@extends('layouts.app_admin')

@section('title', 'Detail Langganan')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Detail Langganan</h1>
            <p class="text-sm text-gray-500">Informasi langganan, paket, dan sekolah.</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">

            {{-- Ringkasan status --}}
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Sekolah</p>
                    <h2 class="text-xl font-semibold text-gray-800">{{ $langganan->sekolah->nama_sekolah ?? '-' }}</h2>
                </div>

                @switch($langganan->status_tampil)
                    @case('aktif')
                        <span
                            class="inline-flex px-3 py-1 rounded-full text-xs font-medium bg-[#16434A]/10 text-[#16434A] border border-[#16434A]/20">Aktif</span>
                    @break

                    @case('kadaluarsa')
                        <span
                            class="inline-flex px-3 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800 border border-amber-200">Kadaluarsa</span>
                    @break

                    @default
                        <span
                            class="inline-flex px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500 border border-gray-200">Nonaktif</span>
                @endswitch
            </div>

            {{-- Paket & periode --}}
            <div class="border-t border-gray-100 pt-6">
                <h2 class="text-sm font-semibold text-gray-800 mb-3 flex items-center gap-2">
                    <i data-lucide="package" class="w-4 h-4 text-[#2563EB]"></i> Paket & Periode
                </h2>
                <dl class="grid grid-cols-2 gap-y-4 gap-x-6 text-sm">
                    <div>
                        <dt class="text-gray-500">Paket</dt>
                        <dd class="font-medium">{{{ ucfirst($langganan->paket->periode ?? '-') }}}  </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Harga</dt>
                        <dd class="font-medium">
                            {{ ($langganan->paket->harga ?? 0) > 0
                                ? 'Rp ' . number_format($langganan->paket->harga, 0, ',', '.') . ' / ' . $langganan->paket->satuan_periode
                                : 'Gratis' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Batas Siswa</dt>
                        <dd class="font-medium">
                            {{ $langganan->paket?->batas_siswa ? number_format($langganan->paket->batas_siswa, 0, ',', '.') : 'Tanpa batas' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Sisa Waktu</dt>
                        <dd class="font-medium">
                            @if ($langganan->status === 'nonaktif')
                                -
                            @elseif ($sisaHari > 0)
                                {{ $sisaHari }} hari lagi
                            @elseif ($sisaHari === 0)
                                Berakhir hari ini
                            @else
                                Lewat {{ abs($sisaHari) }} hari
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Tanggal Mulai</dt>
                        <dd class="font-medium">{{ $langganan->tanggal_mulai->translatedFormat('d F Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Tanggal Berakhir</dt>
                        <dd class="font-medium">{{ $langganan->tanggal_berakhir->translatedFormat('d F Y') }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Sekolah --}}
            <div class="border-t border-gray-100 pt-6">
                <h2 class="text-sm font-semibold text-gray-800 mb-3 flex items-center gap-2">
                    <i data-lucide="school" class="w-4 h-4 text-[#2563EB]"></i> Sekolah
                </h2>
                @if ($langganan->sekolah)
                    <dl class="grid grid-cols-2 gap-y-4 gap-x-6 text-sm">
                        <div>
                            <dt class="text-gray-500">Nama Sekolah</dt>
                            <dd class="font-medium">{{ $langganan->sekolah->nama_sekolah }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">NPSN</dt>
                            <dd class="font-medium">{{ $langganan->sekolah->npsn ?? '-' }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-gray-500">Alamat</dt>
                            <dd class="font-medium">{{ $langganan->sekolah->alamat_sekolah ?? '-' }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="text-sm text-gray-400">Data sekolah tidak ditemukan.</p>
                @endif
            </div>

            {{-- Admin sekolah --}}
            <div class="border-t border-gray-100 pt-6">
                <h2 class="text-sm font-semibold text-gray-800 mb-3 flex items-center gap-2">
                    <i data-lucide="users" class="w-4 h-4 text-[#2563EB]"></i> Admin Sekolah
                </h2>
                @forelse ($admins as $admin)
                    <div
                        class="flex items-center justify-between py-2 text-sm {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                        <div>
                            <p class="font-medium text-gray-800">{{ $admin->name }}</p>
                            <p class="text-xs text-gray-500">{{ $admin->email }}</p>
                        </div>
                        <a href="{{ route('superadmin.admin-sekolah.show', $admin->id) }}"
                            class="text-xs font-medium text-[#2563EB] hover:underline">Lihat akun</a>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Belum ada akun admin untuk sekolah ini.</p>
                @endforelse
            </div>

            <div class="border-t border-gray-100 pt-6 flex items-center justify-end gap-3">
                <a href="{{ route('superadmin.langganan') }}"
                    class="px-4 py-2 bg-white border border-gray-300 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50">
                    Kembali
                </a>
            </div>
        </div>
    </div>
@endsection
