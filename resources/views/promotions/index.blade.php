@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h1>Promo & Diskon</h1>
                <p class="muted">Kelola promo dasar untuk transaksi tenant. Auto-apply bisa dikembangkan dari rule ini.</p>
            </div>
            <button type="button" class="btn btn-primary" data-modal-open="promotionCreateModal">Tambah Promo</button>
        </div>

        <form method="get" class="filter-row">
            <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau kode promo">
            <button class="btn btn-secondary" type="submit">Cari</button>
            <a class="btn btn-secondary" href="{{ route('promotions.index') }}">Reset</a>
        </form>

        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th class="text-left">Promo</th>
                        <th>Diskon</th>
                        <th>Minimum</th>
                        <th>Periode</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($promotions as $promotion)
                    <tr>
                        <td class="text-left">
                            <div class="table-title">
                                <strong>{{ $promotion->name }}</strong>
                                <small>{{ $promotion->code ?: 'Tanpa kode' }}</small>
                            </div>
                        </td>
                        <td>
                            @if($promotion->discount_type === 'percent')
                                {{ rtrim(rtrim(number_format((float) $promotion->discount_value, 2, ',', '.'), '0'), ',') }}%
                            @else
                                Rp {{ number_format((float) $promotion->discount_value, 0, ',', '.') }}
                            @endif
                        </td>
                        <td>Rp {{ number_format((float) $promotion->minimum_purchase, 0, ',', '.') }}</td>
                        <td>
                            <div>{{ $promotion->starts_at?->format('d/m/Y') ?: '-' }}</div>
                            <span class="muted small">s/d {{ $promotion->ends_at?->format('d/m/Y') ?: '-' }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $promotion->is_active ? 'badge-success' : 'badge-neutral' }}">
                                {{ $promotion->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-secondary btn-small" data-modal-open="promotionEditModal{{ $promotion->id }}">Edit</button>
                                <form method="post" action="{{ route('promotions.destroy', $promotion) }}" data-confirm-delete="Hapus promo ini?">
                                    @csrf
                                    @method('delete')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="table-empty">Belum ada promo.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">{{ $promotions->links() }}</div>
    </section>

    <div class="modal-shell" id="promotionCreateModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Tambah Promo</h3>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('promotions.store') }}">
                @csrf
                <div class="modal-body form-grid">
                    <label class="field">Nama Promo <input name="name" value="{{ old('name') }}" required></label>
                    <label class="field">Kode Promo <input name="code" value="{{ old('code') }}" placeholder="Opsional"></label>
                    <label class="field">
                        Tipe Diskon
                        <select name="discount_type" required>
                            <option value="percent">Persen</option>
                            <option value="fixed">Nominal</option>
                        </select>
                    </label>
                    <label class="field">Nilai Diskon <input type="number" name="discount_value" min="0" step="0.01" value="{{ old('discount_value', 0) }}" required></label>
                    <label class="field">Minimum Pembelian <input type="number" name="minimum_purchase" min="0" step="100" value="{{ old('minimum_purchase', 0) }}"></label>
                    <label class="field">Mulai <input type="date" name="starts_at" value="{{ old('starts_at') }}"></label>
                    <label class="field">Selesai <input type="date" name="ends_at" value="{{ old('ends_at') }}"></label>
                    <label class="checkbox-inline"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
                </div>
                <div class="form-actions modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button class="btn btn-primary" type="submit">Simpan Promo</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($promotions as $promotion)
        <div class="modal-shell" id="promotionEditModal{{ $promotion->id }}" hidden>
            <div class="modal-card">
                <div class="modal-head">
                    <h3>Edit Promo</h3>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('promotions.update', $promotion) }}">
                    @csrf
                    @method('put')
                    <div class="modal-body form-grid">
                        <label class="field">Nama Promo <input name="name" value="{{ $promotion->name }}" required></label>
                        <label class="field">Kode Promo <input name="code" value="{{ $promotion->code }}"></label>
                        <label class="field">
                            Tipe Diskon
                            <select name="discount_type" required>
                                <option value="percent" @selected($promotion->discount_type === 'percent')>Persen</option>
                                <option value="fixed" @selected($promotion->discount_type === 'fixed')>Nominal</option>
                            </select>
                        </label>
                        <label class="field">Nilai Diskon <input type="number" name="discount_value" min="0" step="0.01" value="{{ $promotion->discount_value }}" required></label>
                        <label class="field">Minimum Pembelian <input type="number" name="minimum_purchase" min="0" step="100" value="{{ $promotion->minimum_purchase }}"></label>
                        <label class="field">Mulai <input type="date" name="starts_at" value="{{ $promotion->starts_at?->format('Y-m-d') }}"></label>
                        <label class="field">Selesai <input type="date" name="ends_at" value="{{ $promotion->ends_at?->format('Y-m-d') }}"></label>
                        <label class="checkbox-inline"><input type="checkbox" name="is_active" value="1" @checked($promotion->is_active)> Aktif</label>
                    </div>
                    <div class="form-actions modal-actions">
                        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                        <button class="btn btn-primary" type="submit">Update Promo</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
