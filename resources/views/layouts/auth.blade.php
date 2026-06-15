<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'POS SaaS') }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="auth-body">
    <main class="auth-wrapper">
        <section class="auth-hero-panel">
            <p class="auth-kicker">Restaurant POS</p>
            <h1>Operasional restoran dalam satu dashboard.</h1>
            <p>Kelola kasir, dapur, stok, QR meja, barcode, dan laporan tanpa struktur yang berat untuk cPanel.</p>
            <div class="auth-feature-list">
                <span>Kasir cepat</span>
                <span>Kitchen display</span>
                <span>QR order meja</span>
            </div>
        </section>
        @yield('content')
    </main>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
