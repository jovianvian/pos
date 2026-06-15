@extends('layouts.app')

@section('content')
    <div class="row-head">
        <div>
            <h1>POS Kasir</h1>
            <p class="muted">Transaksi restoran cepat saji dengan shift, meja, nomor antrean, dan stok otomatis.</p>
        </div>
        <a href="{{ route('shifts.index') }}" class="btn btn-secondary">Kelola Shift</a>
    </div>

    @if(!$selectedBranch)
        <div class="alert alert-danger">Belum ada cabang aktif. Owner perlu membuat cabang terlebih dahulu.</div>
    @else
        <div
            class="pos-layout"
            id="posApp"
            data-checkout-url="{{ route('pos.checkout') }}"
            data-tax-rate="{{ (float) ($settings->default_tax_rate ?? 0) }}"
            data-service-charge-rate="{{ (float) ($settings->service_charge_rate ?? 0) }}"
            data-service-charge-enabled="{{ !empty($settings?->enable_service_charge) ? '1' : '0' }}"
        >
            <div class="pos-mobile-tabs" id="posMobileTabs">
                <button type="button" class="tab-link active" data-pos-tab="products">Produk</button>
                <button type="button" class="tab-link" data-pos-tab="cart">
                    Keranjang (<span id="cartCount">0</span>)
                </button>
            </div>

            <section class="card pos-products" id="posProductsSection">
                <div class="pos-toolbar">
                    <form method="get" action="{{ route('pos.index') }}" class="pos-branch-form">
                        <label>Cabang</label>
                        <select name="branch_id" class="input" data-auto-submit>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($selectedBranch->id === $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </form>
                    <div>
                        <span class="badge {{ $activeShift ? 'badge-success' : 'badge-danger' }}">
                            {{ $activeShift ? 'Shift aktif' : 'Shift belum dibuka' }}
                        </span>
                    </div>
                </div>

                @unless($activeShift)
                    <form method="post" action="{{ route('shifts.open') }}" class="shift-open-box" id="shiftOpenForm">
                        @csrf
                        <input type="hidden" name="branch_id" value="{{ $selectedBranch->id }}">
                        <input type="hidden" name="verification_auth_photo" id="verificationPhoto">
                        <input type="hidden" name="verification_method" value="face">

                        <div class="field">
                            <label>Modal awal kas</label>
                            <input type="number" name="opening_cash" class="input" min="0" step="100" value="0">
                        </div>

                        <div class="verification-preview verification-preview--compact" id="verificationPreview" hidden>
                            <img src="" id="verificationImg" class="verification-preview__image verification-preview__image--large">
                            <p class="small muted">Foto verifikasi terekam.</p>
                        </div>

                        <div class="shift-open-actions">
                            <button type="button" class="btn btn-secondary shift-open-actions__button" id="startShiftVerification">Scan Muka</button>
                            <button type="submit" class="btn btn-primary shift-open-actions__button" id="submitShift">Buka Shift</button>
                        </div>
                    </form>
                @endunless

                <div class="barcode-scan-box">
                    <label for="barcodeScan">Scan Barcode Barang</label>
                    <div class="barcode-scan-row">
                        <input type="text" id="barcodeScan" class="input" placeholder="Scan barcode lalu Enter..." autocomplete="off">
                        <div class="barcode-scan-actions">
                            <button type="button" class="btn btn-primary" id="barcodeScanButton">Tambah</button>
                            <button type="button" class="btn btn-secondary" id="cameraScanButton">Scan Kamera</button>
                        </div>
                    </div>
                    <small class="muted">Gunakan scanner fisik, kamera HP/laptop, atau ketik kode manual. Produk akan langsung masuk keranjang tanpa perlu fokus ke input.</small>
                </div>

                <div class="filter-row pos-filter-row">
                    <input type="text" id="productSearch" placeholder="Cari produk, SKU, barcode..." class="input">
                    <select id="categoryFilter" class="input">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-secondary" id="clearCart">Kosongkan</button>
                </div>

                <div class="product-grid restaurant-product-grid" id="productGrid">
                    @forelse($products as $product)
                        <button
                            type="button"
                            class="product-item restaurant-product-card"
                            data-product-id="{{ $product->id }}"
                            data-product-name="{{ $product->name }}"
                            data-product-price="{{ $product->sell_price }}"
                            data-product-category="{{ $product->category_id }}"
                            data-product-sku="{{ $product->sku }}"
                            data-product-barcode="{{ $product->barcode }}"
                            data-product-modifiers="{{ $product->modifiers->map(fn($modifier) => [
                                'id' => $modifier->id,
                                'name' => $modifier->name,
                                'price_delta' => (float) $modifier->price_delta,
                            ])->values()->toJson() }}"
                        >
                            <span>{{ $product->name }}</span>
                            <small>{{ $product->category?->name ?? 'Tanpa kategori' }}</small>
                            <strong>Rp {{ number_format($product->sell_price, 0, ',', '.') }}</strong>
                            @if($product->product_type === 'bundle')
                                <em>Paket</em>
                            @endif
                        </button>
                    @empty
                        <div class="empty-state">Belum ada produk aktif.</div>
                    @endforelse
                </div>
            </section>

            <section class="card pos-cart-panel" id="posCartSection">
                <div class="row-head compact">
                    <div>
                        <h3>Keranjang</h3>
                        <p class="muted small">Harga final tetap dihitung ulang di server.</p>
                    </div>
                    <span class="badge badge-primary" id="queuePreview">Antrean otomatis</span>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>Mode Layanan</label>
                        <select id="serviceMode" class="input">
                            <option value="takeaway">Takeaway</option>
                            <option value="dine_in">Dine-in</option>
                            <option value="delivery">Delivery</option>
                        </select>
                    </div>
                    <div class="field" id="tableField" hidden>
                        <label>Nomor Meja</label>
                        <select id="diningTable" class="input">
                            <option value="">Pilih meja</option>
                            @foreach($diningTables as $table)
                                <option value="{{ $table->id }}">{{ $table->code }} - {{ $table->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field span-2">
                        <label>Customer</label>
                        <select id="customerId" class="input">
                            <option value="">Umum / walk-in</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}{{ $customer->phone ? ' - '.$customer->phone : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="cartItems" class="cart-items"></div>

                <div class="cart-summary">
                    <div><span>Subtotal</span><strong id="subtotalTotal">Rp 0</strong></div>
                    <div><span>Diskon</span><strong id="discountTotal">Rp 0</strong></div>
                    <div><span>Estimasi Pajak</span><strong id="taxTotal">Rp 0</strong></div>
                    <div><span>Service Charge</span><strong id="serviceChargeTotal">Rp 0</strong></div>
                    <div><span>Total</span><strong id="grandTotal">Rp 0</strong></div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>Kode Promo</label>
                        <input type="text" id="promoCode" class="input" placeholder="Opsional">
                    </div>
                    <div class="field">
                        <label>Diskon Manual</label>
                        <input type="number" id="manualDiscount" class="input" min="0" step="100" placeholder="0">
                    </div>
                    <div class="field">
                        <label>Metode Pembayaran</label>
                        <select id="paymentMethod" class="input">
                            @foreach($paymentMethods as $method)
                                <option value="{{ $method->id }}">{{ $method->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>Nominal Dibayar</label>
                        <input type="number" id="paidAmount" class="input" min="0" step="100" placeholder="0">
                    </div>
                    <div class="field span-2">
                        <label>Catatan</label>
                        <textarea id="orderNotes" class="input" placeholder="Contoh: tanpa bawang, bungkus terpisah"></textarea>
                    </div>
                </div>

                <div class="cart-change">Kembalian: <strong id="changeAmount">Rp 0</strong></div>
                <button type="button" class="btn btn-primary checkout-button" id="checkoutButton" @disabled(!$activeShift)>Simpan Transaksi</button>
                <div id="posMessage" class="pos-message" aria-live="polite"></div>
            </section>

            <div class="modifier-modal" id="modifierModal" hidden>
                <div class="modifier-modal-card">
                    <div class="row-head compact">
                        <div>
                            <h3 id="modifierModalTitle">Pilih Add-on</h3>
                            <p class="muted small">Opsional, akan ikut tercatat di kitchen dan receipt.</p>
                        </div>
                        <button type="button" class="btn btn-secondary btn-small" id="modifierClose">Tutup</button>
                    </div>
                    <div class="modifier-options" id="modifierOptions"></div>
                    <label class="field">
                        Catatan item
                        <input type="text" class="input" id="modifierItemNote" maxlength="160" placeholder="Contoh: tanpa saus, level pedas 2">
                    </label>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" id="modifierSkip">Tanpa Add-on</button>
                        <button type="button" class="btn btn-primary" id="modifierConfirm">Tambah ke Keranjang</button>
                    </div>
                </div>
            </div>

            <div class="camera-scan-modal" id="cameraScanModal" hidden>
                <div class="camera-scan-card">
                    <div class="row-head compact">
                        <div>
                            <h3 id="cameraModalTitle">Scan Barcode / QR Produk</h3>
                            <p class="muted small" id="cameraModalDesc">Arahkan kamera ke barcode produk. Jika kode cocok, produk langsung masuk keranjang.</p>
                        </div>
                        <button type="button" class="btn btn-secondary btn-small" id="cameraScanClose">Tutup</button>
                    </div>
                    <div class="camera-scan-frame">
                        <video id="cameraScanVideo" class="camera-scan-video" autoplay playsinline muted></video>
                        <div class="camera-scan-guide" id="cameraScanGuide" aria-hidden="true"></div>
                        <canvas id="cameraCanvas" class="camera-scan-canvas" hidden></canvas>
                    </div>
                    <p class="camera-scan-status" id="cameraScanStatus">Menunggu akses kamera...</p>
                    <div id="cameraActionArea" class="camera-action-area" hidden>
                        <button type="button" class="btn btn-primary w-full" id="capturePhotoButton">Ambil Foto Verifikasi</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/face-api.min.js') }}"></script>
    <script src="{{ asset('js/face-verification.js') }}"></script>
    <script src="{{ asset('js/pages/pos.js') }}"></script>
@endpush
