@extends('layouts.app')

@section('content')
    <section class="card">
        <div class="row-head">
            <div>
                <h3>Edit Produk</h3>
                <p class="muted">Perbarui data produk, tipe paket, dan isi paket.</p>
            </div>
            <a href="{{ route('products.index') }}" class="btn btn-secondary">Kembali</a>
        </div>

        <form method="post" action="{{ route('products.update', $product) }}" class="form-stack product-form" data-product-form>
            @csrf
            @method('PUT')

            @include('products.partials.form', ['product' => $product])

            <div class="form-actions">
                <a href="{{ route('products.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            </div>
        </form>
    </section>
@endsection
