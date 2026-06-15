@extends('layouts.app')

@section('content')
    <section class="card">
        <div class="row-head">
            <div>
                <h3>Tambah Produk</h3>
                <p class="muted">Gunakan tipe paket jika produk berisi gabungan beberapa produk non paket.</p>
            </div>
            <a href="{{ route('products.index') }}" class="btn btn-secondary">Kembali</a>
        </div>

        <form method="post" action="{{ route('products.store') }}" class="form-stack product-form" data-product-form>
            @csrf

            @include('products.partials.form', ['product' => null])

            <div class="form-actions">
                <a href="{{ route('products.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary" type="submit">Simpan Produk</button>
            </div>
        </form>
    </section>
@endsection
