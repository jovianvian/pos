<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} - {{ config('app.name', 'POS SaaS') }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="error-body">
    <main class="error-shell">
        <section class="error-card">
            <span class="error-code">{{ $code }}</span>
            <p class="auth-kicker">{{ $eyebrow ?? 'System Notice' }}</p>
            <h1>{{ $title }}</h1>
            <p>{{ $message }}</p>
            <div class="action-row">
                @auth
                    <a class="btn btn-primary" href="{{ route('dashboard') }}">Kembali ke Dashboard</a>
                @else
                    <a class="btn btn-primary" href="{{ route('login') }}">Login</a>
                @endauth
                <button class="btn btn-secondary" type="button" data-history-back>Kembali</button>
            </div>
        </section>
    </main>
</body>
</html>
