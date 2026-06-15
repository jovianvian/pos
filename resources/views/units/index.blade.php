@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h3>Unit</h3>
                <p class="muted">Kelola satuan produk seperti pcs, porsi, cup, paket, atau gram.</p>
            </div>
            <button type="button" class="btn btn-primary" data-modal-open="unitCreateModal">Tambah Unit</button>
        </div>

        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th class="text-left">Nama</th>
                        <th>Simbol</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($units as $unit)
                    <tr>
                        <td class="text-left">
                            <div class="table-title">
                                <strong>{{ $unit->name }}</strong>
                                <small>Satuan produk</small>
                            </div>
                        </td>
                        <td><span class="badge badge-primary">{{ $unit->symbol }}</span></td>
                        <td>
                            <span class="badge {{ $unit->is_active ? 'badge-success' : 'badge-neutral' }}">
                                {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-secondary btn-small" data-modal-open="unitEditModal{{ $unit->id }}">Edit</button>
                                <form method="post" action="{{ route('units.destroy', $unit) }}" data-confirm-delete="Hapus unit ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="table-empty">Belum ada unit.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">{{ $units->links() }}</div>
    </section>

    <div class="modal-shell" id="unitCreateModal" hidden>
        <div class="modal-card modal-card-sm">
            <div class="modal-head">
                <h3>Tambah Unit</h3>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('units.store') }}">
                @csrf
                <div class="modal-body form-grid">
                    <label class="field">
                        Nama unit
                        <input name="name" placeholder="Contoh: Pieces" required>
                    </label>
                    <label class="field">
                        Simbol
                        <input name="symbol" placeholder="pcs/kg/ltr" required>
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

    @foreach($units as $unit)
        <div class="modal-shell" id="unitEditModal{{ $unit->id }}" hidden>
            <div class="modal-card modal-card-sm">
                <div class="modal-head">
                    <h3>Edit Unit</h3>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('units.update', $unit) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-body form-grid">
                        <label class="field">
                            Nama unit
                            <input name="name" value="{{ old('name', $unit->name) }}" required>
                        </label>
                        <label class="field">
                            Simbol
                            <input name="symbol" value="{{ old('symbol', $unit->symbol) }}" required>
                        </label>
                        <label class="checkbox-inline span-2">
                            <input type="checkbox" name="is_active" value="1" @checked($unit->is_active)>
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
