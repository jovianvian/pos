@extends('layouts.auth')

@section('content')
    <div class="auth-card">
        <h1>Login POS SaaS</h1>
        <p>Masuk untuk mengelola bisnis tenant Anda.</p>

        <form method="post" action="{{ route('login.store') }}" class="form-stack">
            @csrf
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit" class="btn btn-primary">Login</button>
        </form>

        <div class="auth-divider"><span>atau</span></div>

        <button
            type="button"
            class="btn btn-secondary w-full"
            id="passkeyLoginButton"
            data-options-url="{{ route('passkeys.login.options') }}"
            data-verify-url="{{ route('passkeys.login.verify') }}"
        >
            Login dengan Passkey
        </button>
        <p class="form-help">Isi email dulu, lalu gunakan fingerprint, Face ID, Windows Hello, atau security key.</p>
        <div class="passkey-status" id="passkeyLoginStatus" hidden></div>

        <p class="auth-link">Belum punya tenant? <a href="{{ route('register') }}">Register bisnis</a></p>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/passkeys.js') }}"></script>
@endpush
