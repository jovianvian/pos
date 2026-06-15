@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h1>Customers</h1>
                <p class="muted">Data customer untuk riwayat transaksi dan loyalty sederhana.</p>
            </div>
            <button type="button" class="btn btn-primary" data-modal-open="customerCreateModal">Tambah Customer</button>
        </div>

        <form method="get" class="filter-row">
            <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama, telepon, email">
            <button type="submit" class="btn btn-secondary">Cari</button>
            <a class="btn btn-secondary" href="{{ route('customers.index') }}">Reset</a>
        </form>

        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th class="text-left">Nama</th>
                        <th>Kontak</th>
                        <th>Poin</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <td class="text-left">
                            <div class="table-title">
                                <strong>{{ $customer->name }}</strong>
                                <small>{{ $customer->address ?: 'Alamat belum diisi' }}</small>
                            </div>
                        </td>
                        <td>
                            <div>{{ $customer->phone ?: '-' }}</div>
                            <span class="muted small">{{ $customer->email ?: '-' }}</span>
                        </td>
                        <td>{{ number_format($customer->points) }}</td>
                        <td>
                            <span class="badge {{ $customer->is_active ? 'badge-success' : 'badge-neutral' }}">
                                {{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-secondary btn-small" data-modal-open="customerEditModal{{ $customer->id }}">Edit</button>
                                <form method="post" action="{{ route('customers.destroy', $customer) }}" data-confirm-delete="Hapus customer ini?">
                                    @csrf
                                    @method('delete')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="table-empty">Belum ada customer.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">{{ $customers->links() }}</div>
    </section>

    <div class="modal-shell" id="customerCreateModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Tambah Customer</h3>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('customers.store') }}">
                @csrf
                <div class="modal-body form-grid">
                    <label class="field">Nama <input name="name" required></label>
                    <label class="field">Telepon <input name="phone"></label>
                    <label class="field">Email <input type="email" name="email"></label>
                    <label class="field">Tanggal Lahir <input type="date" name="birth_date"></label>
                    <label class="field span-2">Alamat <textarea name="address"></textarea></label>
                    <label class="checkbox-inline span-2"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
                </div>
                <div class="form-actions modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button class="btn btn-primary" type="submit">Simpan Customer</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($customers as $customer)
        <div class="modal-shell" id="customerEditModal{{ $customer->id }}" hidden>
            <div class="modal-card">
                <div class="modal-head">
                    <h3>Edit Customer</h3>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('customers.update', $customer) }}">
                    @csrf
                    @method('put')
                    <div class="modal-body form-grid">
                        <label class="field">Nama <input name="name" value="{{ $customer->name }}" required></label>
                        <label class="field">Telepon <input name="phone" value="{{ $customer->phone }}"></label>
                        <label class="field">Email <input type="email" name="email" value="{{ $customer->email }}"></label>
                        <label class="field">Tanggal Lahir <input type="date" name="birth_date" value="{{ $customer->birth_date?->format('Y-m-d') }}"></label>
                        <label class="field span-2">Alamat <textarea name="address">{{ $customer->address }}</textarea></label>
                        <label class="checkbox-inline span-2"><input type="checkbox" name="is_active" value="1" @checked($customer->is_active)> Aktif</label>
                    </div>
                    <div class="form-actions modal-actions">
                        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                        <button class="btn btn-primary" type="submit">Perbarui Customer</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
