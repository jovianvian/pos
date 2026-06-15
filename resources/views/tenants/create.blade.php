@extends('layouts.app')

@section('content')
    <section class="card">
        <h3>Tambah Tenant</h3>
        <form method="post" action="{{ route('tenants.store') }}" class="form-stack">
            @csrf
            <label>Nama Bisnis</label>
            <input name="name" value="{{ old('name') }}" required>
            <label>Slug</label>
            <input name="slug" value="{{ old('slug') }}" required>
            <label>Email Bisnis</label>
            <input type="email" name="business_email" value="{{ old('business_email') }}">
            <label>Telepon</label>
            <input name="business_phone" value="{{ old('business_phone') }}">
            <label>Timezone</label>
            <input name="timezone" value="{{ old('timezone', 'Asia/Jakarta') }}" required>
            <label>Currency</label>
            <input name="currency" value="{{ old('currency', 'IDR') }}" required>
            <label>Paket Langganan</label>
            <select name="subscription_plan_id" required>
                @foreach($plans as $plan)
                    <option value="{{ $plan->id }}" @selected(old('subscription_plan_id') == $plan->id)>
                        {{ $plan->name }} - Rp {{ number_format($plan->price_monthly, 0, ',', '.') }}/bulan
                    </option>
                @endforeach
            </select>
            <label class="checkbox-inline">
                <input type="checkbox" name="is_active" value="1" checked>
                Aktif
            </label>
            <button class="btn btn-primary" type="submit">Simpan</button>
        </form>
    </section>
@endsection
