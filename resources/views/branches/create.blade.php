@extends('layouts.app')

@section('content')
    <section class="card">
        <h3>Tambah Cabang</h3>
        <form method="post" action="{{ route('branches.store') }}" class="form-stack">
            @csrf
            <label>Nama Cabang</label>
            <input name="name" value="{{ old('name') }}" required>
            <label>Kode Cabang</label>
            <input name="code" value="{{ old('code') }}" required>
            <label>Alamat</label>
            <input name="address" value="{{ old('address') }}">
            <label>Telepon</label>
            <input name="phone" value="{{ old('phone') }}">
            <label class="checkbox-inline">
                <input type="checkbox" name="is_active" value="1" checked>
                Aktif
            </label>
            <div class="form-actions">
                <a href="{{ route('branches.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary" type="submit">Simpan</button>
            </div>
        </form>
    </section>
@endsection
