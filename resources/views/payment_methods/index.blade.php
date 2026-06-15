@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h3>Metode Pembayaran</h3>
                <p class="muted">Atur cara bayar kasir seperti cash, QRIS, debit, transfer, atau e-wallet.</p>
            </div>
            <button type="button" class="btn btn-primary" data-modal-open="paymentMethodCreateModal">Tambah Metode</button>
        </div>

        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th class="text-left">Nama</th>
                        <th>Kode</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($paymentMethods as $paymentMethod)
                    <tr>
                        <td class="text-left">
                            <div class="table-title">
                                <strong>{{ $paymentMethod->name }}</strong>
                                <small>Metode pembayaran kasir</small>
                            </div>
                        </td>
                        <td><span class="badge badge-primary">{{ $paymentMethod->code }}</span></td>
                        <td>
                            <span class="badge {{ $paymentMethod->is_active ? 'badge-success' : 'badge-neutral' }}">
                                {{ $paymentMethod->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-secondary btn-small" data-modal-open="paymentMethodEditModal{{ $paymentMethod->id }}">Edit</button>
                                <form method="post" action="{{ route('payment-methods.destroy', $paymentMethod) }}" data-confirm-delete="Hapus metode pembayaran ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="table-empty">Belum ada metode pembayaran.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">{{ $paymentMethods->links() }}</div>
    </section>

    <div class="modal-shell" id="paymentMethodCreateModal" hidden>
        <div class="modal-card modal-card-sm">
            <div class="modal-head">
                <h3>Tambah Metode Pembayaran</h3>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('payment-methods.store') }}">
                @csrf
                <div class="modal-body form-grid">
                    <label class="field">
                        Nama metode
                        <input name="name" placeholder="Contoh: Cash" required>
                    </label>
                    <label class="field">
                        Kode
                        <input name="code" placeholder="Contoh: cash" required>
                    </label>
                    <label class="checkbox-inline span-2">
                        <input type="checkbox" name="is_active" value="1" checked>
                        Aktif
                    </label>
                </div>
                <div class="form-actions modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button class="btn btn-primary" type="submit">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($paymentMethods as $paymentMethod)
        <div class="modal-shell" id="paymentMethodEditModal{{ $paymentMethod->id }}" hidden>
            <div class="modal-card modal-card-sm">
                <div class="modal-head">
                    <h3>Edit Metode Pembayaran</h3>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('payment-methods.update', $paymentMethod) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-body form-grid">
                        <label class="field">
                            Nama metode
                            <input name="name" value="{{ old('name', $paymentMethod->name) }}" required>
                        </label>
                        <label class="field">
                            Kode
                            <input name="code" value="{{ old('code', $paymentMethod->code) }}" required>
                        </label>
                        <label class="checkbox-inline span-2">
                            <input type="checkbox" name="is_active" value="1" @checked($paymentMethod->is_active)>
                            Aktif
                        </label>
                    </div>
                    <div class="form-actions modal-actions">
                        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                        <button class="btn btn-primary" type="submit">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
