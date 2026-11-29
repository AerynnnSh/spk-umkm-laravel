<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | SPK Prioritas UMKM Binaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
{{-- Header atas: topbar saja (bukan sticky). Hero + flowsteps + tabs
     mengikuti struktur Space: topbar -> hero -> flowsteps -> nav tabs
     (sticky) -> lede + Catatan bobot -> isi page -> footer. --}}
<header class="site-head">
    <div class="container topbar-inner">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark" aria-hidden="true">SPK</span>
            <span class="brand-text"><span>SPK UMKM Binaan</span><span class="brand-sub">Sistem Pendukung Keputusan &middot; Metode AHP + SAW</span></span>
        </a>
        <div class="topbar-user">
            @auth
                <div class="user-chip">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ auth()->user()->email }}</span>
                </div>
                <span class="badge {{ auth()->user()->role === 'admin' ? 'badge-admin' : 'badge-manager' }}">{{ auth()->user()->role === 'admin' ? 'Admin' : 'Manager' }}</span>
                <button type="button" class="rolehelp" id="roleHelpBtn" aria-label="Bantuan peran" title="Hak akses peran">?</button>
                @if(auth()->user()->role === 'admin')
                    <a class="btn btn-ghost btn-sm" href="{{ route('users.index') }}">Kelola User</a>
                @endif
                <form action="{{ route('logout') }}" method="POST" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Logout</button>
                </form>
            @endauth
        </div>
    </div>
</header>

<div class="container">
    @include('partials.hero')
    @php
        // State flowsteps ikut JS Space (renderSteps, 0-based):
        // Dashboard -1 (tidak ada yang done/now), Kriteria 0,
        // Alternatif 1, Matriks 2, AHP 3, Perhitungan 4, Ranking 5.
        $stepIdx = -1;
        $stepOrder = ['kriteria.*' => 0, 'alternatif.*' => 1, 'matriks.*' => 2, 'ahp.*' => 3, 'perhitungan.*' => 4, 'ranking.*' => 5];
        foreach ($stepOrder as $pattern => $idx) {
            if (request()->routeIs($pattern)) { $stepIdx = $idx; break; }
        }
    @endphp
    @include('partials.steps', ['stepIdx' => $stepIdx])
</div>

<nav class="tabs-wrap" aria-label="Navigasi utama">
    <div class="container">
        <div class="tabs" role="tablist">
            <span class="tab-pill" aria-hidden="true"></span>
            <a class="tab {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="tab {{ request()->routeIs('kriteria.*') ? 'active' : '' }}" href="{{ route('kriteria.index') }}">Kriteria</a>
            <a class="tab {{ request()->routeIs('alternatif.*') ? 'active' : '' }}" href="{{ route('alternatif.index') }}">Alternatif</a>
            <a class="tab {{ request()->routeIs('matriks.*') ? 'active' : '' }}" href="{{ route('matriks.index') }}">Matriks</a>
            <a class="tab {{ request()->routeIs('ahp.*') ? 'active' : '' }}" href="{{ route('ahp.index') }}">AHP</a>
            <a class="tab {{ request()->routeIs('perhitungan.*') ? 'active' : '' }}" href="{{ route('perhitungan.index') }}">Perhitungan</a>
            <a class="tab {{ request()->routeIs('ranking.*') ? 'active' : '' }}" href="{{ route('ranking.index') }}">Ranking</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="intro">
        <p class="lede">SAW: nilai dinormalisasi terhadap maksimum, dikali bobot, dijumlahkan jadi skor akhir. Skor tertinggi jadi prioritas pertama.</p>
        <div class="notice" role="note">
            <strong>Catatan bobot</strong>
            <p>Bobot dari AHP (CR {{ number_format($hero['cr'] ?? 0.0335, 4, ',', '.') }}).</p>
        </div>
    </div>

    {{-- Kunci flash yang dipakai controller: sukses / peringatan / error. --}}
    @if(session('sukses') ?? session('success'))
        <div class="toast" role="status">{{ session('sukses') ?? session('success') }}</div>
    @endif
    @if(session('peringatan') ?? session('warning'))
        <div class="alert alert-warning" role="alert">{{ session('peringatan') ?? session('warning') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <main>
        @yield('content')
    </main>
</div>

<footer class="footer">
    <div class="container footer-inner">
        <span>&copy; Kelompok 7 SPK Paralel E</span>
        <img class="footer-logo" src="{{ asset('images/logo-upn.png') }}" alt="Logo UPN Veteran Jawa Timur" width="132" height="40">
    </div>
</footer>

@include('partials.modal-confirm')
@include('partials.role-info')

{{-- Popover rincian saat hover baris tabel ranking (Space: #rowPop). --}}
<div class="row-pop" id="rowPop" hidden></div>

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
