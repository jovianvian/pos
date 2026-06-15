@extends('layouts.auth')

@section('content')
    <div class="auth-card auth-card-wide">
        <h1>Register Bisnis POS</h1>
        <p>Buat tenant baru, akun owner, cabang utama, dan metode pembayaran dasar.</p>

        <form method="post" action="{{ route('register.store') }}" class="form-stack">
            @csrf

            <label>Nama Bisnis</label>
            <input type="text" name="business_name" value="{{ old('business_name') }}" required>
            @error('business_name')<small class="error-text">{{ $message }}</small>@enderror

            <label>Email Bisnis</label>
            <input type="email" name="business_email" value="{{ old('business_email') }}">
            @error('business_email')<small class="error-text">{{ $message }}</small>@enderror

            <label>Telepon Bisnis</label>
            <input type="text" name="business_phone" value="{{ old('business_phone') }}">
            @error('business_phone')<small class="error-text">{{ $message }}</small>@enderror

            <label>Nama Owner</label>
            <input type="text" name="owner_name" value="{{ old('owner_name') }}" required>
            @error('owner_name')<small class="error-text">{{ $message }}</small>@enderror

            <label>Email Owner</label>
            <input type="email" name="owner_email" value="{{ old('owner_email') }}" required>
            @error('owner_email')<small class="error-text">{{ $message }}</small>@enderror

            <label>Password</label>
            <input type="password" name="password" required>
            @error('password')<small class="error-text">{{ $message }}</small>@enderror

            <label>Konfirmasi Password</label>
            <input type="password" name="password_confirmation" required>

            <button type="submit" class="btn btn-primary">Buat Tenant</button>
        </form>

        <p class="auth-link">Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
    </div>
@endsection
