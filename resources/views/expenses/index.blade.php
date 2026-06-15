@extends('layouts.app')

@section('content')
    <div class="page-header">
        <div>
            <h1>Beban Operasional</h1>
            <p>Catat gaji, sewa, infrastruktur, utilitas, dan beban lain sebagai sumber laporan akuntansi.</p>
        </div>
        <button type="button" class="btn btn-primary" data-modal-open="expenseCreateModal">Tambah Beban</button>
    </div>

    <form method="get" class="filter-bar">
        <div class="form-group">
            <label>Search</label>
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Nomor, penerima, deskripsi">
        </div>
        <div class="form-group">
            <label>Kategori</label>
            <select name="category">
                <option value="">Semua Kategori</option>
                @foreach($categories as $value => $label)
                    <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Dari Tanggal</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}">
        </div>
        <div class="form-group">
            <label>Sampai Tanggal</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}">
        </div>
        <button class="btn btn-primary" type="submit">Filter</button>
        <a class="btn btn-secondary" href="{{ route('expenses.index') }}">Reset</a>
    </form>

    <div class="stats-grid">
        <div class="stat-card">
            <span>Total Beban</span>
            <strong>Rp {{ number_format($summary['total'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Gaji</span>
            <strong>Rp {{ number_format($summary['salary'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Sewa</span>
            <strong>Rp {{ number_format($summary['rent'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Infrastruktur</span>
            <strong>Rp {{ number_format($summary['infrastructure'], 0, ',', '.') }}</strong>
        </div>
    </div>

    <div class="card table-card">
        <div class="table-responsive">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No Beban</th>
                        <th>Kategori</th>
                        <th class="text-left">Deskripsi</th>
                        <th>Cabang</th>
                        <th>Metode</th>
                        <th>Jumlah</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $expense)
                        <tr>
                            <td>{{ $expense->expense_date?->format('d M Y') }}</td>
                            <td>{{ $expense->expense_number }}</td>
                            <td><span class="badge">{{ $expense->categoryLabel() }}</span></td>
                            <td class="text-left">
                                <div class="table-title">
                                    <strong>{{ $expense->description }}</strong>
                                    <small>{{ $expense->payee ?: '-' }}</small>
                                </div>
                            </td>
                            <td>{{ $expense->branch?->name ?? 'Semua Cabang' }}</td>
                            <td>{{ $expense->paymentMethodLabel() }}</td>
                            <td>Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                            <td>
                                <div class="table-actions">
                                    <button type="button" class="btn btn-secondary btn-small" data-modal-open="expenseEditModal{{ $expense->id }}">Edit</button>
                                    <form method="post" action="{{ route('expenses.destroy', $expense) }}" data-confirm-delete="Hapus catatan beban ini?">
                                        @csrf
                                        @method('delete')
                                        <button type="submit" class="btn btn-danger btn-small">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="table-empty">Belum ada beban operasional.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-footer">{{ $expenses->links() }}</div>
    </div>

    <div class="modal-shell" id="expenseCreateModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h2>Tambah Beban Operasional</h2>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('expenses.store') }}">
                @csrf
                <div class="modal-body">
                    @include('expenses.partials.form', ['expense' => null])
                </div>
                <div class="form-actions modal-actions">
                    <button type="button" class="btn" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($expenses as $expense)
        <div class="modal-shell" id="expenseEditModal{{ $expense->id }}" hidden>
            <div class="modal-card">
                <div class="modal-head">
                    <h2>Edit Beban Operasional</h2>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('expenses.update', $expense) }}">
                    @csrf
                    @method('put')
                    <div class="modal-body">
                        @include('expenses.partials.form', ['expense' => $expense])
                    </div>
                    <div class="form-actions modal-actions">
                        <button type="button" class="btn" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-primary">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
