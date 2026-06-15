@extends('layouts.app')

@section('content')
    <section class="card">
        <h3>Edit Cabang</h3>
        <form method="post" action="{{ route('branches.update', $branch) }}" class="form-stack">
            @csrf
            @method('PUT')
            <label>Nama Cabang</label>
            <input name="name" value="{{ old('name', $branch->name) }}" required>
            <label>Kode Cabang</label>
            <input name="code" value="{{ old('code', $branch->code) }}" required>
            <label>Alamat</label>
            <input name="address" value="{{ old('address', $branch->address) }}">
            <label>Telepon</label>
            <input name="phone" value="{{ old('phone', $branch->phone) }}">
            <label class="checkbox-inline">
                <input type="checkbox" name="is_active" value="1" @checked($branch->is_active)>
                Aktif
            </label>
            <div class="form-actions">
                <a href="{{ route('branches.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            </div>
        </form>
    </section>
@endsection
