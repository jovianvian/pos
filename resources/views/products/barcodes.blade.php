<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Cetak Barcode Produk' }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="barcode-print-body">
    <main class="barcode-print-page">
        <div class="barcode-print-toolbar no-print">
            <div>
                <h1>{{ $title ?? 'Cetak Barcode Produk' }}</h1>
                <p>{{ $products->count() }} produk dengan barcode siap dicetak.</p>
            </div>
            <div class="action-row">
                <a class="btn" href="{{ route('products.index') }}">Kembali</a>
                <button type="button" class="btn btn-primary" data-print-page>Cetak</button>
            </div>
        </div>

        @if($products->isEmpty())
            <section class="barcode-empty">
                <h2>Belum ada barcode produk</h2>
                <p>Isi field barcode di data produk terlebih dahulu, lalu buka halaman cetak lagi.</p>
            </section>
        @else
            <section class="barcode-print-grid">
                @foreach($products as $product)
                    <article class="barcode-print-label">
                        <div class="barcode-print-title">{{ $product->name }}</div>
                        <div class="barcode-print-meta">
                            <span>SKU: {{ $product->sku ?: '-' }}</span>
                            <span>Harga: Rp {{ number_format((float) $product->sell_price, 0, ',', '.') }}</span>
                        </div>
                        <div class="barcode-print-box">
                            {!! $barcodeService->code128Svg((string) $product->barcode, 62, 2) !!}
                        </div>
                        <div class="barcode-print-code">{{ $product->barcode }}</div>
                    </article>
                @endforeach
            </section>
        @endif
    </main>

    <script src="{{ asset('js/pages/barcode-print.js') }}"></script>
</body>
</html>
