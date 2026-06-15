@extends('layouts.app')

@php
    $typeLabels = [
        'physical' => 'Non Paket - Barang',
        'service' => 'Non Paket - Jasa',
        'bundle' => 'Paket',
    ];
@endphp

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h3>Data Produk</h3>
                <p class="muted">Satu tempat untuk mengelola menu reguler, paket, barcode, harga, dan add-on.</p>
            </div>
            <div class="action-row">
                <a class="btn" href="{{ route('products.barcodes.print') }}" target="_blank" rel="noopener">Cetak Semua Barcode</a>
                <button type="button" class="btn btn-primary" data-modal-open="productCreateModal">Tambah Produk</button>
            </div>
        </div>

        <div class="tabs" data-product-filter-root>
            <button type="button" class="tab active" data-product-filter="all">Semua</button>
            <button type="button" class="tab" data-product-filter="regular">Non Paket</button>
            <button type="button" class="tab" data-product-filter="bundle">Paket</button>
        </div>

        <form method="get" class="filter-row">
            <input name="q" placeholder="Cari nama/SKU/barcode..." value="{{ $keyword }}" data-product-search>
            <select name="category_id">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string)$categoryId === (string)$category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary" type="submit">Filter Server</button>
            @if($keyword !== '' || $categoryId)
                <a class="btn" href="{{ route('products.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th class="text-left">Nama</th>
                        <th>SKU / Barcode</th>
                        <th>Kategori</th>
                        <th>Harga Jual</th>
                        <th>Tipe</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($products as $product)
                    @php($rowType = $product->isBundle() ? 'bundle' : 'regular')
                    <tr data-product-row data-product-type="{{ $rowType }}" data-product-keyword="{{ strtolower($product->name.' '.$product->sku.' '.$product->barcode.' '.$product->category?->name) }}">
                        <td class="text-left">
                            <div class="table-title">
                                <strong>{{ $product->name }}</strong>
                            @if($product->isBundle())
                                <small>
                                    {{ $product->bundleItems->count() }} isi paket
                                </small>
                            @elseif($product->modifiers->isNotEmpty())
                                <small>
                                    {{ $product->modifiers->count() }} modifier/add-on
                                </small>
                            @endif
                            </div>
                        </td>
                        <td>
                            <div>{{ $product->sku ?: '-' }}</div>
                            <div class="muted small">{{ $product->barcode ?: '-' }}</div>
                        </td>
                        <td>{{ $product->category?->name ?: '-' }}</td>
                        <td>Rp {{ number_format((float) $product->sell_price, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge {{ $product->isBundle() ? 'badge-primary' : 'badge-neutral' }}">
                                {{ $typeLabels[$product->product_type] ?? $product->product_type }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $product->is_active ? 'badge-success' : 'badge-danger' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                @if($product->barcode)
                                    <a class="btn btn-secondary btn-small" href="{{ route('products.barcode', $product) }}" target="_blank" rel="noopener">Barcode</a>
                                @else
                                    <span class="badge badge-neutral">Barcode kosong</span>
                                @endif
                                <button type="button" class="btn btn-secondary btn-small" data-modal-open="productEditModal{{ $product->id }}">Edit</button>
                                <form method="post" action="{{ route('products.destroy', $product) }}" data-confirm-delete="Hapus produk ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr data-product-empty><td colspan="7" class="table-empty">Belum ada produk.</td></tr>
                @endforelse
                    <tr data-product-no-result hidden><td colspan="7" class="table-empty">Tidak ada produk yang cocok dengan filter.</td></tr>
                </tbody>
            </table>
        </div>

        <div class="table-footer">{{ $products->links() }}</div>
    </section>

    <div class="modal-shell" id="productCreateModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Tambah Produk</h3>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('products.store') }}" data-product-form>
                @csrf
                <div class="modal-body">
                    @include('products.partials.form', ['product' => null])
                </div>
                <div class="form-actions modal-actions">
                    <button type="button" class="btn" data-modal-close>Batal</button>
                    <button class="btn btn-primary" type="submit">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($products as $product)
        <div class="modal-shell" id="productEditModal{{ $product->id }}" hidden>
            <div class="modal-card">
                <div class="modal-head">
                    <h3>Edit Produk: {{ $product->name }}</h3>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('products.update', $product) }}" data-product-form>
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        @include('products.partials.form', ['product' => $product])
                    </div>
                    <div class="form-actions modal-actions">
                        <button type="button" class="btn" data-modal-close>Batal</button>
                        <button class="btn btn-primary" type="submit">Perbarui Produk</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
