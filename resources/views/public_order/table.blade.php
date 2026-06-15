<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Menu {{ $tenant->name }} - {{ $table->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="public-menu-body">
    <main
        class="public-menu-shell"
        id="publicTableOrder"
        data-currency="IDR"
    >
        <section class="public-menu-hero">
            <div>
                <span>Scan & Order Meja</span>
                <h1>{{ $tenant->name }}</h1>
                <p>{{ $table->branch?->name ?? 'Cabang' }} | {{ $table->name }} | Kode {{ $table->code }}</p>
            </div>
            <div class="public-menu-hero-card">
                <small>Status meja</small>
                <strong>{{ $table->name }}</strong>
                <span>Pesan dulu, bayar di kasir</span>
            </div>
        </section>

        @if(session('success'))
            <div class="public-menu-alert public-menu-alert-success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="public-menu-alert public-menu-alert-error">
                {{ $errors->first() }}
            </div>
        @endif

        <section class="public-order-layout">
            <div class="public-order-menu">
                @forelse($products as $categoryName => $items)
                    <section class="public-menu-section">
                        <div class="public-menu-section-head">
                            <div>
                                <span>Kategori</span>
                                <h2>{{ $categoryName }}</h2>
                            </div>
                            <small>{{ $items->count() }} menu</small>
                        </div>
                        <div class="public-menu-grid">
                            @foreach($items as $product)
                                <article class="public-menu-item public-menu-order-item">
                                    <div>
                                        <strong>{{ $product->name }}</strong>
                                        <p>{{ $product->description ?: 'Menu siap dipesan dari meja Anda.' }}</p>
                                        @if($product->isBundle())
                                            <span class="badge badge-neutral">Paket</span>
                                        @endif
                                    </div>
                                    <div class="public-menu-price-action">
                                        <span>Rp {{ number_format($product->sell_price, 0, ',', '.') }}</span>
                                        <button
                                            type="button"
                                            class="btn btn-primary btn-small"
                                            data-public-add-item
                                            data-product-id="{{ $product->id }}"
                                            data-product-name="{{ $product->name }}"
                                            data-product-price="{{ $product->sell_price }}"
                                            data-product-modifiers="{{ $product->modifiers->map(fn($modifier) => [
                                                'id' => $modifier->id,
                                                'name' => $modifier->name,
                                                'price_delta' => (float) $modifier->price_delta,
                                            ])->values()->toJson() }}"
                                        >
                                            Tambah
                                        </button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <section class="public-menu-section">
                        <div class="empty-state">Menu belum tersedia.</div>
                    </section>
                @endforelse
            </div>

            <aside class="public-order-cart">
                <div class="public-cart-head">
                    <div>
                        <span>Ringkasan</span>
                        <h2>Pesanan Anda</h2>
                    </div>
                    <strong>{{ $table->code }}</strong>
                </div>
                <p class="muted">Pesanan dikirim ke dapur sebagai order pending. Pembayaran tetap diselesaikan di kasir.</p>

                <div class="public-cart-items" data-public-cart-items>
                    <div class="empty-state">Belum ada item.</div>
                </div>

                <div class="public-cart-total">
                    <span>Total estimasi</span>
                    <strong data-public-total>Rp 0</strong>
                </div>

                <form method="post" action="{{ route('public.table-order.store', [$tenant, $table->public_token]) }}" class="public-order-form" data-public-order-form>
                    @csrf
                    <input type="hidden" name="order_payload" data-public-order-payload>

                    <label>
                        Nama pelanggan
                        <input type="text" name="customer_name" value="{{ old('customer_name') }}" maxlength="120" required placeholder="Contoh: Jovian">
                    </label>

                    <label>
                        Nomor HP (opsional)
                        <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" maxlength="40" placeholder="Untuk konfirmasi jika perlu">
                    </label>

                    <label>
                        Catatan
                        <textarea name="notes" maxlength="500" placeholder="Contoh: tanpa saus pedas">{{ old('notes') }}</textarea>
                    </label>

                    <button type="submit" class="btn btn-primary public-submit-button" data-public-submit disabled>Kirim Pesanan</button>
                    <p class="public-form-note">Harga final dan pembayaran tetap dikonfirmasi oleh kasir.</p>
                </form>
            </aside>
        </section>

        <div class="modifier-modal" id="publicModifierModal" hidden>
            <div class="modifier-modal-card">
                <div class="row-head compact">
                    <div>
                        <h3 id="publicModifierTitle">Pilih Add-on</h3>
                        <p class="muted small">Opsional untuk pesanan meja.</p>
                    </div>
                    <button type="button" class="btn btn-secondary btn-small" data-public-modifier-close>Tutup</button>
                </div>
                <div class="modifier-options" data-public-modifier-options></div>
                <label>
                    Catatan item
                    <input type="text" data-public-modifier-note maxlength="160" placeholder="Contoh: tanpa saus">
                </label>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-public-modifier-skip>Tanpa Add-on</button>
                    <button type="button" class="btn btn-primary" data-public-modifier-confirm>Tambah</button>
                </div>
            </div>
        </div>
    </main>

    <script src="{{ asset('js/pages/public-table-order.js') }}"></script>
</body>
</html>
