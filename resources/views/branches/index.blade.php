@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h3>Daftar Cabang</h3>
                <p class="muted">Kelola outlet restoran dan lokasi operasional tenant.</p>
            </div>
            <button type="button" class="btn btn-primary" data-modal-open="branchCreateModal">Tambah Cabang</button>
        </div>

        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th class="text-left">Nama</th>
                        <th>Kode</th>
                        <th>Telepon</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($branches as $branch)
                    <tr>
                        <td class="text-left">
                            <div class="table-title">
                                <strong>{{ $branch->name }}</strong>
                                <small>{{ $branch->address ?: 'Alamat belum diisi' }}</small>
                            </div>
                        </td>
                        <td><span class="badge badge-primary">{{ $branch->code }}</span></td>
                        <td>{{ $branch->phone ?: '-' }}</td>
                        <td>
                            <span class="badge {{ $branch->is_active ? 'badge-success' : 'badge-neutral' }}">
                                {{ $branch->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-secondary btn-small" data-modal-open="branchEditModal{{ $branch->id }}">Edit</button>
                                <form method="post" action="{{ route('branches.destroy', $branch) }}" data-confirm-delete="Hapus cabang ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="table-empty">Belum ada cabang.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">{{ $branches->links() }}</div>
    </section>

    <div class="modal-shell" id="branchCreateModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Tambah Cabang</h3>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('branches.store') }}">
                @csrf
                <div class="modal-body form-grid">
                    <label class="field">Nama Cabang <input name="name" value="{{ old('name') }}" required></label>
                    <label class="field">Kode Cabang <input name="code" value="{{ old('code') }}" required></label>
                    <label class="field span-2">Alamat <textarea name="address">{{ old('address') }}</textarea></label>
                    <label class="field">Telepon <input name="phone" value="{{ old('phone') }}"></label>
                    <label class="checkbox-inline"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
                </div>
                <div class="form-actions modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button class="btn btn-primary" type="submit">Simpan Cabang</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($branches as $branch)
        <div class="modal-shell" id="branchEditModal{{ $branch->id }}" hidden>
            <div class="modal-card">
                <div class="modal-head">
                    <h3>Edit Cabang</h3>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('branches.update', $branch) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-body form-grid">
                        <label class="field">Nama Cabang <input name="name" value="{{ old('name', $branch->name) }}" required></label>
                        <label class="field">Kode Cabang <input name="code" value="{{ old('code', $branch->code) }}" required></label>
                        <label class="field span-2">Alamat <textarea name="address">{{ old('address', $branch->address) }}</textarea></label>
                        <label class="field">Telepon <input name="phone" value="{{ old('phone', $branch->phone) }}"></label>
                        <label class="checkbox-inline"><input type="checkbox" name="is_active" value="1" @checked($branch->is_active)> Aktif</label>
                    </div>
                    <div class="form-actions modal-actions">
                        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                        <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
