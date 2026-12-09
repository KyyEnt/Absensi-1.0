@extends('layouts.auth')

@section('title', 'Register')

@section('content')
    <h1>Register</h1>
    <p class="sub">Ajukan pendaftaran sekolah untuk diverifikasi oleh Super Admin.</p>

    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        <div class="field">
            <label for="name">Nama lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}"
                   class="@error('name') is-invalid @enderror"
                   autocomplete="name" required autofocus>
            @error('name')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="@error('email') is-invalid @enderror"
                   autocomplete="email" required>
            @error('email')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="nama_sekolah">Nama sekolah</label>
            <input id="nama_sekolah" type="text" name="nama_sekolah" value="{{ old('nama_sekolah') }}"
                   class="@error('nama_sekolah') is-invalid @enderror"
                   required>
            @error('nama_sekolah')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="npsn">NPSN (opsional)</label>
            <input id="npsn" type="text" name="npsn" value="{{ old('npsn') }}"
                   class="@error('npsn') is-invalid @enderror">
            @error('npsn')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="no_telp">No. Telepon / WhatsApp (opsional)</label>
            <input id="no_telp" type="text" name="no_telp" value="{{ old('no_telp') }}"
                   class="@error('no_telp') is-invalid @enderror">
            @error('no_telp')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="alamat_sekolah">Alamat sekolah (opsional)</label>
            <input id="alamat_sekolah" type="text" name="alamat_sekolah" value="{{ old('alamat_sekolah') }}"
                   class="@error('alamat_sekolah') is-invalid @enderror">
            @error('alamat_sekolah')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">Kata sandi</label>
            <input id="password" type="password" name="password"
                   class="@error('password') is-invalid @enderror"
                   autocomplete="new-password" required>
            @error('password')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn">Ajukan Pendaftaran</button>
    </form>

    <p class="switch">Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
@endsection