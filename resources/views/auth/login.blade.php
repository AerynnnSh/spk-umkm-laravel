@extends('layouts.guest')

@section('title', 'Login')

@section('content')
<div class="login-card {{ $errors->any() ? 'shake' : '' }}">
    <div class="login-visual">
        <img src="{{ asset('images/pasar-umkm.jpg') }}" alt="Pasar tradisional UMKM">
        <div class="login-visual-text">
            <h1>SPK Prioritas UMKM Binaan</h1>
            <p>Penentuan prioritas UMKM binaan &middot; Metode AHP + SAW</p>
        </div>
    </div>
    <div class="login-form">
        <h2>Masuk</h2>
        <p class="sub">Masuk untuk mengelola penentuan prioritas UMKM binaan.</p>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">Email atau kata sandi salah.</div>
        @endif

        <form id="login-form" action="{{ route('login.post') }}" method="POST">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="{{ $errors->has('email') ? 'input-error' : '' }}">
                @error('email')
                    <p class="error-text">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required autocomplete="current-password" class="{{ $errors->has('password') ? 'input-error' : '' }}">
                    <button type="button" class="peek-btn" data-peek="password" aria-label="Lihat kata sandi">Lihat</button>
                </div>
                @error('password')
                    <p class="error-text">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label class="check" for="remember">
                    <input type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    <span>Ingat saya</span>
                </label>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%">Login</button>
        </form>

        <div class="demo-box">
            <strong>Akun demo untuk ujian</strong>
            <p class="demo-note">Klik <em>Isi</em> untuk mengisi form secara otomatis.</p>
            <div class="demo-row">
                <span><strong>Admin</strong> <code>admin@spk.local</code> / <code>admin123</code></span>
                <button type="button" class="btn btn-ghost btn-sm" data-fill-login data-email="admin@spk.local" data-password="admin123">Isi</button>
            </div>
            <div class="demo-row">
                <span><strong>Manager</strong> <code>manager@spk.local</code> / <code>manager123</code></span>
                <button type="button" class="btn btn-ghost btn-sm" data-fill-login data-email="manager@spk.local" data-password="manager123">Isi</button>
            </div>
        </div>
    </div>
</div>
@endsection
