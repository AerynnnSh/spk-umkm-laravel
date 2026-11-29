<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Login') | SPK Prioritas UMKM Binaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="guest-wrap">
    <main class="guest-main">
        @yield('content')
    </main>
    <footer class="footer">
        <div class="container footer-inner">
            <span>&copy; Kelompok 7 SPK Paralel E</span>
            <img class="footer-logo" src="{{ asset('images/logo-upn.png') }}" alt="Logo UPN Veteran Jawa Timur" width="132" height="40">
        </div>
    </footer>
</div>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
