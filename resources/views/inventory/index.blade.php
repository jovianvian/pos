@extends('layouts.app')

@section('content')
    <div class="row-head">
        <div>
            <h1>Inventory</h1>
            <p class="muted">Kelola stok masuk, stok keluar, dan minimum stok per cabang.</p>
        </div>
        <button type="button" class="btn btn-primary" data-modal-open="stockAdjustModal">Tambah Pergerakan Stok</button>
    </div>

    <section class="card">
        <form method="get" class="filter-row">
            <select name="branch_id">
                <option value="">Semua cabang</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-secondary" type="submit">Filter</button>
            <a class="btn btn-secondary" href="{{ route('inventory.index') }}">Reset</a>
        </form>
    </section>

    <section class="card table-card">
        <h3>Stok Saat Ini</h3>
        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th>Cabang</th>
                        <th class="text-left">Produk</th>
                        <th>Qty</th>
                        <th>Min</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stocks as $stock)
                        <tr>
                            <td>{{ $stock->branch?->name }}</td>
                            <td class="text-left">{{ $stock->product?->name }}</td>
                            <td>{{ rtrim(rtrim(number_format($stock->qty, 2, '.', ''), '0'), '.') }}</td>
                            <td>{{ rtrim(rtrim(number_format($stock->min_qty, 2, '.', ''), '0'), '.') }}</td>
                            <td>
                                @if($stock->qty <= $stock->min_qty)
                                    <span class="badge badge-danger">Low Stock</span>
                                @else
                                    <span class="badge badge-success">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-empty">Belum ada data stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-footer">{{ $stocks->links() }}</div>
    </section>

    <section class="card table-card">
        <h3>Riwayat Terbaru</h3>
        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Cabang</th>
                        <th class="text-left">Produk</th>
                        <th>Tipe</th>
                        <th>Qty</th>
                        <th>Before</th>
                        <th>After</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $movement)
                        <tr>
                            <td>{{ $movement->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $movement->branch?->name }}</td>
                            <td class="text-left">{{ $movement->product?->name }}</td>
                            <td>{{ $movement->movement_type }}</td>
                            <td>{{ rtrim(rtrim(number_format($movement->qty, 2, '.', ''), '0'), '.') }}</td>
                            <td>{{ rtrim(rtrim(number_format($movement->stock_before, 2, '.', ''), '0'), '.') }}</td>
                            <td>{{ rtrim(rtrim(number_format($movement->stock_after, 2, '.', ''), '0'), '.') }}</td>
                            <td>{{ $movement->creator?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="table-empty">Belum ada riwayat stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="modal-shell" id="stockAdjustModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Tambah Pergerakan Stok</h3>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('inventory.adjust') }}">
                @csrf
                <div class="modal-body form-grid">
                    <label class="field">
                        Cabang
                        <select name="branch_id" required>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        Produk
                        <select name="product_id" required>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        Tipe Pergerakan
                        <select name="movement_type" required>
                            <option value="opening_stock">Stok Awal</option>
                            <option value="purchase">Pembelian/Stok Masuk</option>
                            <option value="adjustment_in">Adjustment Masuk</option>
                            <option value="adjustment_out">Adjustment Keluar</option>
                            <option value="damaged">Rusak/Terbuang</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </label>
                    <label class="field">Qty <input type="number" step="0.01" min="0.01" name="qty" required></label>
                    <label class="field">Minimum Stok <input type="number" step="0.01" min="0" name="min_qty" placeholder="Opsional"></label>
                    <label class="field">Catatan <input type="text" name="notes" maxlength="500"></label>
                </div>
                <div class="form-actions modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button class="btn btn-primary" type="submit">Simpan Pergerakan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
