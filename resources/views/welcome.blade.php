<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'POS SaaS') }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="auth-body">
    <main class="auth-wrapper">
        <section class="auth-hero-panel">
            <p class="auth-kicker">Restaurant POS</p>
            <h1>Satu pintu untuk kasir, dapur, stok, dan laporan.</h1>
            <p>Dirancang untuk operasional restoran yang butuh cepat di kasir, jelas di dapur, dan tetap mudah dipasang di cPanel.</p>
            <div class="auth-feature-list">
                <span>QR meja</span>
                <span>Barcode produk</span>
                <span>Laporan ringkas</span>
            </div>
        </section>
        <section class="auth-card auth-card-wide">
            <p class="auth-kicker">Restaurant POS</p>
            <h1>{{ config('app.name', 'POS SaaS') }}</h1>
            <p>Sistem POS restoran untuk kasir, dapur, stok, QR meja, barcode produk, dan laporan operasional.</p>
            <div class="action-row">
                @auth
                    <a class="btn btn-primary" href="{{ route('dashboard') }}">Masuk Dashboard</a>
                @else
                    <a class="btn btn-primary" href="{{ route('login') }}">Login</a>
                    @if(Route::has('register'))
                        <a class="btn btn-secondary" href="{{ route('register') }}">Register Bisnis</a>
                    @endif
                @endauth
            </div>
        </section>
    </main>
    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
