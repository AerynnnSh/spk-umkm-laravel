<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | SPK Prioritas UMKM Binaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="has-sidebar">
@php
    // Urutan langkah SPK (dipakai sidebar "Alur Perhitungan").
    // Dashboard = -1 (belum ada langkah aktif), Kriteria 0 ... Ranking 5.
    $stepIdx = -1;
    $stepOrder = ['kriteria.*' => 0, 'alternatif.*' => 1, 'matriks.*' => 2, 'ahp.*' => 3, 'perhitungan.*' => 4, 'ranking.*' => 5];
    foreach ($stepOrder as $pattern => $idx) {
        if (request()->routeIs($pattern)) { $stepIdx = $idx; break; }
    }
    $flowMenu = [
        ['label' => 'Kriteria', 'route' => 'kriteria.index', 'pattern' => 'kriteria.*', 'icon' => 'list', 'desc' => 'Daftar kriteria, jenis, skala penilaian, dan bobot.'],
        ['label' => 'Alternatif', 'route' => 'alternatif.index', 'pattern' => 'alternatif.*', 'icon' => 'store', 'desc' => 'Data UMKM pendaftar beserta isian formulirnya.'],
        ['label' => 'Matriks', 'route' => 'matriks.index', 'pattern' => 'matriks.*', 'icon' => 'table', 'desc' => 'Matriks keputusan (X) dan bobot kriteria (W).'],
        ['label' => 'AHP', 'route' => 'ahp.index', 'pattern' => 'ahp.*', 'icon' => 'scale', 'desc' => 'Perbandingan berpasangan, bobot, dan uji konsistensi.'],
        ['label' => 'Perhitungan', 'route' => 'perhitungan.index', 'pattern' => 'perhitungan.*', 'icon' => 'calc', 'desc' => 'Normalisasi SAW dan skor akhir tiap alternatif.'],
        ['label' => 'Ranking', 'route' => 'ranking.index', 'pattern' => 'ranking.*', 'icon' => 'trophy', 'desc' => 'Peringkat akhir UMKM binaan dari skor tertinggi.'],
    ];
    $isDashboard = request()->routeIs('dashboard');
    $pageDesc = $isDashboard ? 'Ringkasan hasil penentuan prioritas UMKM binaan.' : (request()->routeIs('users.*') ? 'Kelola akun yang dapat mengakses aplikasi.' : (request()->routeIs('periode.*') ? 'History hasil perhitungan per tahun (setahun sekali).' : (request()->routeIs('aktivitas.*') ? 'Catatan perubahan data (tambah, ubah, hapus) beserta pelakunya.' : (request()->routeIs('prioritas.*') ? 'UMKM Perlu Pembinaan, diurutkan dari skor SAW terendah.' : ''))));
    $periodeAktif = null;
    try { $periodeAktif = \App\Models\Periode::aktif(); } catch (\Throwable) { $periodeAktif = null; }
    foreach ($flowMenu as $m) { if (request()->routeIs($m['pattern'])) { $pageDesc = $m['desc']; } }
    $user = auth()->user();
    $inisial = $user ? collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') : '?';
    $crNilai = $hero['cr'] ?? 0.0335;
@endphp

<div class="app-shell">
    {{-- ===================== SIDEBAR ===================== --}}
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
        <div class="sb-glow" aria-hidden="true"></div>
        <div class="sb-top">
            <a class="sb-brand" href="{{ route('dashboard') }}">
                <span class="sb-logo">@include('partials.icon', ['name' => 'chart', 'size' => 22, 'stroke' => 2.4])</span>
                <span class="sb-brand-text">
                    <strong>SPK UMKM</strong>
                    <span>Prioritas Binaan &middot; AHP + SAW</span>
                </span>
            </a>
            <button type="button" class="sb-close" id="sidebarClose" aria-label="Tutup menu">@include('partials.icon', ['name' => 'close'])</button>
        </div>

        <nav class="sb-nav">
            <p class="sb-label">Menu utama</p>
            <a class="sb-link {{ $isDashboard ? 'active' : '' }}" href="{{ route('dashboard') }}" @if($isDashboard) aria-current="page" @endif>
                <span class="sb-ico">@include('partials.icon', ['name' => 'grid'])</span>
                <span class="sb-text">Dashboard</span>
            </a>

            <p class="sb-label">Alur perhitungan</p>
            <ol class="sb-flow">
                @foreach($flowMenu as $i => $m)
                    @php $state = $i < $stepIdx ? 'done' : ($i === $stepIdx ? 'active' : ''); @endphp
                    <li>
                        <a class="sb-link {{ $state }}" href="{{ route($m['route']) }}" @if($state === 'active') aria-current="page" @endif>
                            <span class="sb-ico">@include('partials.icon', ['name' => $m['icon']])</span>
                            <span class="sb-text">{{ $m['label'] }}</span>
                            <span class="sb-step" aria-hidden="true">@if($state === 'done')@include('partials.icon', ['name' => 'check', 'size' => 12, 'stroke' => 3])@else{{ $i + 1 }}@endif</span>
                        </a>
                    </li>
                @endforeach
            </ol>

            <a class="sb-link {{ request()->routeIs('prioritas.*') ? 'active' : '' }}" href="{{ route('prioritas.index') }}" @if(request()->routeIs('prioritas.*')) aria-current="page" @endif>
                <span class="sb-ico">@include('partials.icon', ['name' => 'flag'])</span>
                <span class="sb-text">Prioritas Pembinaan</span>
            </a>

            <p class="sb-label">Arsip</p>
            <a class="sb-link {{ request()->routeIs('periode.*') ? 'active' : '' }}" href="{{ route('periode.index') }}" @if(request()->routeIs('periode.*')) aria-current="page" @endif>
                <span class="sb-ico">@include('partials.icon', ['name' => 'calendar'])</span>
                <span class="sb-text">Riwayat Periode</span>
            </a>
            @if($user && $user->role === 'admin')
                <a class="sb-link {{ request()->routeIs('aktivitas.*') ? 'active' : '' }}" href="{{ route('aktivitas.index') }}" @if(request()->routeIs('aktivitas.*')) aria-current="page" @endif>
                    <span class="sb-ico">@include('partials.icon', ['name' => 'clock'])</span>
                    <span class="sb-text">Riwayat Aktivitas</span>
                </a>
            @endif

            @if($user && $user->role === 'admin')
                <p class="sb-label">Administrasi</p>
                <a class="sb-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                    <span class="sb-ico">@include('partials.icon', ['name' => 'users'])</span>
                    <span class="sb-text">Kelola Pengguna</span>
                </a>
            @endif
        </nav>

        <div class="sb-bottom">
            <div class="sb-cr">
                <span class="sb-cr-ico">@include('partials.icon', ['name' => 'shield', 'size' => 18])</span>
                <span>
                    <strong>Bobot AHP konsisten</strong>
                    <span>CR {{ number_format($crNilai, 4, ',', '.') }} &le; 0,10</span>
                </span>
            </div>
            @auth
                <div class="sb-user">
                    <span class="sb-avatar" aria-hidden="true">{{ $inisial }}</span>
                    <span class="sb-user-text">
                        <strong>{{ $user->name }}</strong>
                        <span>{{ $user->email }}</span>
                    </span>
                    <span class="badge {{ $user->role === 'admin' ? 'badge-admin' : 'badge-manager' }}">{{ $user->role === 'admin' ? 'Admin' : 'Manager' }}</span>
                </div>
                <div class="sb-actions">
                    <button type="button" class="sb-btn" id="roleHelpBtn" aria-label="Bantuan peran" title="Hak akses peran">@include('partials.icon', ['name' => 'help', 'size' => 18])<span>Hak akses</span></button>
                    <form action="{{ route('logout') }}" method="POST" class="inline-form">
                        @csrf
                        <button type="submit" class="sb-btn sb-btn-out">@include('partials.icon', ['name' => 'logout', 'size' => 18])<span>Logout</span></button>
                    </form>
                </div>
            @endauth
        </div>
    </aside>
    <div class="sb-backdrop" id="sidebarBackdrop" hidden></div>

    {{-- ===================== KONTEN ===================== --}}
    <div class="main-area">
        <header class="topbar">
            <button type="button" class="tb-menu" id="sidebarOpen" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">@include('partials.icon', ['name' => 'menu', 'size' => 22])</button>
            <div class="tb-title">
                <p class="tb-crumb">SPK UMKM Binaan @include('partials.icon', ['name' => 'chevron', 'size' => 12, 'stroke' => 2.4]) <span>@yield('title', 'Dashboard')</span></p>
                <h1 class="tb-h1">@yield('title', 'Dashboard')</h1>
                @if($pageDesc)<p class="tb-desc">{{ $pageDesc }}</p>@endif
            </div>
            <div class="tb-right">
                @if($stepIdx >= 0)
                    <span class="tb-chip tb-step">Langkah {{ $stepIdx + 1 }} dari 6</span>
                @endif
                @if($periodeAktif)
                    <a class="tb-chip" href="{{ route('periode.index') }}" title="Periode aktif — klik untuk riwayat periode">@include('partials.icon', ['name' => 'calendar', 'size' => 15]) Periode {{ $periodeAktif->tahun }}</a>
                @endif
                <span class="tb-chip tb-chip-cr" title="Consistency Ratio bobot AHP">@include('partials.icon', ['name' => 'shield', 'size' => 15]) CR {{ number_format($crNilai, 4, ',', '.') }}</span>
                @auth
                    <span class="tb-avatar" title="{{ $user->name }}">{{ $inisial }}</span>
                @endauth
            </div>
        </header>

        <div class="content">
            @if($isDashboard)
                @include('partials.hero')
                <div class="intro">
                    <p class="lede">SAW: nilai dinormalisasi terhadap maksimum, dikali bobot, dijumlahkan jadi skor akhir. Skor tertinggi jadi prioritas pertama.</p>
                    <div class="notice" role="note">
                        <strong>Catatan bobot</strong>
                        <p>Bobot dari AHP (CR {{ number_format($crNilai, 4, ',', '.') }}).</p>
                    </div>
                </div>
            @endif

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
    </div>
</div>

@include('partials.modal-confirm')
@include('partials.role-info')

{{-- Popover rincian saat hover baris tabel ranking. --}}
<div class="row-pop" id="rowPop" hidden></div>

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
