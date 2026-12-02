@extends('layouts.guest')

@section('title', 'Login')

@section('content')
<div class="login-card login-card-solo {{ $errors->any() ? 'shake' : '' }}">
    <div class="login-form">
        <div class="login-brand">
            <div class="login-logos">
                <img src="{{ asset('images/logo-rumah-bumn.png') }}" alt="Logo Rumah BUMN Sidoarjo" width="94" height="48">
                <span class="login-logos-sep" aria-hidden="true"></span>
                <img src="{{ asset('images/logo-bri.png') }}" alt="Logo BRI" width="96" height="37">
            </div>
            <h1>SPK Prioritas UMKM Binaan</h1>
            <p>Penentuan prioritas UMKM binaan &middot; Metode AHP + SAW</p>
        </div>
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
    </div>
</div>
@endsection
