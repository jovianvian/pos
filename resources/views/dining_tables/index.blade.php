@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h3>Meja Restoran</h3>
                <p class="muted">Atur nomor meja, kapasitas, dan status untuk layanan dine-in.</p>
            </div>
            <button type="button" class="btn btn-primary" data-modal-open="tableCreateModal">Tambah Meja</button>
        </div>

        <form method="get" action="{{ route('dining-tables.index') }}" class="filter-row">
            <div></div>
            <select name="branch_id">
                <option value="">Semua cabang</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($branchId === $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-secondary" type="submit">Filter</button>
        </form>

        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th class="text-left">Meja</th>
                        <th>Cabang</th>
                        <th>Kapasitas</th>
                        <th>Status</th>
                        <th>Sesi Aktif</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($tables as $table)
                    <tr>
                        <td class="text-left">
                            <div class="table-title">
                                <strong>{{ $table->code }} - {{ $table->name }}</strong>
                                <small>{{ $table->is_active ? 'Meja aktif' : 'Meja nonaktif' }}</small>
                            </div>
                        </td>
                        <td>{{ $table->branch?->name ?? '-' }}</td>
                        <td>{{ number_format($table->capacity) }} orang</td>
                        <td><span class="badge badge-neutral">{{ ucfirst($table->status) }}</span></td>
                        <td>
                            @if($table->activeSession)
                                <div class="table-title">
                                    <strong>{{ $table->activeSession->customer_name ?: 'Walk-in' }}</strong>
                                    <small>{{ $table->activeSession->guest_count }} tamu - Rp {{ number_format($table->activeSession->total_amount, 0, ',', '.') }}</small>
                                </div>
                            @else
                                <span class="muted">Belum ada sesi</span>
                            @endif
                        </td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-secondary btn-small" href="{{ route('dining-tables.barcode', $table) }}">QR Code</a>
                                <button type="button" class="btn btn-secondary btn-small" data-modal-open="tableEditModal{{ $table->id }}">Edit</button>
                                @if($table->activeSession)
                                    <form method="post" action="{{ route('dining-tables.close-session', $table) }}">
                                        @csrf
                                        <button class="btn btn-warning btn-small" type="submit">Tutup Sesi</button>
                                    </form>
                                @elseif($table->is_active && $table->status !== 'inactive')
                                    <button type="button" class="btn btn-primary btn-small" data-modal-open="tableSessionModal{{ $table->id }}">Buka Sesi</button>
                                @endif
                                <form method="post" action="{{ route('dining-tables.destroy', $table) }}" data-confirm-delete="Hapus meja ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="table-empty">Belum ada meja.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">{{ $tables->links() }}</div>
    </section>

    <div class="modal-shell" id="tableCreateModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Tambah Meja</h3>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('dining-tables.store') }}">
                @csrf
                <div class="modal-body form-grid">
                    <label class="field">
                        Cabang
                        <select name="branch_id" required>
                            <option value="">Pilih cabang</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id', $branchId) == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">Kode Meja <input name="code" value="{{ old('code') }}" placeholder="A01" required></label>
                    <label class="field">Nama Meja <input name="name" value="{{ old('name') }}" placeholder="Meja A01" required></label>
                    <label class="field">Kapasitas <input type="number" name="capacity" value="{{ old('capacity', 4) }}" min="1" required></label>
                    <label class="field">
                        Status
                        <select name="status" required>
                            <option value="available">Available</option>
                            <option value="reserved">Reserved</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </label>
                    <label class="checkbox-inline"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
                </div>
                <div class="form-actions modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button class="btn btn-primary" type="submit">Simpan Meja</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($tables as $table)
        <div class="modal-shell" id="tableEditModal{{ $table->id }}" hidden>
            <div class="modal-card">
                <div class="modal-head">
                    <h3>Edit Meja</h3>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('dining-tables.update', $table) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-body form-grid">
                        <label class="field">
                            Cabang
                            <select name="branch_id" required>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected($table->branch_id === $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="field">Kode Meja <input name="code" value="{{ $table->code }}" required></label>
                        <label class="field">Nama Meja <input name="name" value="{{ $table->name }}" required></label>
                        <label class="field">Kapasitas <input type="number" name="capacity" value="{{ $table->capacity }}" min="1" required></label>
                        <label class="field">
                            Status
                            <select name="status" required>
                                @foreach(['available', 'occupied', 'reserved', 'inactive'] as $status)
                                    <option value="{{ $status }}" @selected($table->status === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="checkbox-inline"><input type="checkbox" name="is_active" value="1" @checked($table->is_active)> Aktif</label>
                    </div>
                    <div class="form-actions modal-actions">
                        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                        <button class="btn btn-primary" type="submit">Perbarui Meja</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal-shell" id="tableSessionModal{{ $table->id }}" hidden>
            <div class="modal-card modal-card-sm">
                <div class="modal-head">
                    <h3>Buka Sesi {{ $table->code }}</h3>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('dining-tables.open-session', $table) }}">
                    @csrf
                    <div class="modal-body form-grid">
                        <label class="field">Nama Customer <input name="customer_name" placeholder="Walk-in"></label>
                        <label class="field">Jumlah Tamu <input type="number" name="guest_count" value="1" min="1" max="99"></label>
                    </div>
                    <div class="form-actions modal-actions">
                        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                        <button class="btn btn-primary" type="submit">Buka Sesi</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
