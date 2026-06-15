@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h3>Kategori</h3>
                <p class="muted">Kelola kategori menu restoran, paket, minuman, dan add-on.</p>
            </div>
            <button type="button" class="btn btn-primary" data-modal-open="categoryCreateModal">Tambah Kategori</button>
        </div>

        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th class="text-left">Nama</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td class="text-left">
                            <div class="table-title">
                                <strong>{{ $category->name }}</strong>
                                <small>Kategori produk dan menu</small>
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $category->is_active ? 'badge-success' : 'badge-neutral' }}">
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-secondary btn-small" data-modal-open="categoryEditModal{{ $category->id }}">Edit</button>
                                <form method="post" action="{{ route('categories.destroy', $category) }}" data-confirm-delete="Hapus kategori ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="table-empty">Belum ada kategori.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">{{ $categories->links() }}</div>
    </section>

    <div class="modal-shell" id="categoryCreateModal" hidden>
        <div class="modal-card modal-card-sm">
            <div class="modal-head">
                <h3>Tambah Kategori</h3>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('categories.store') }}">
                @csrf
                <div class="modal-body">
                    <label class="field">
                        Nama kategori
                        <input name="name" placeholder="Contoh: Minuman, Paket Hemat" required>
                    </label>
                    <label class="checkbox-inline">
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

    @foreach($categories as $category)
        <div class="modal-shell" id="categoryEditModal{{ $category->id }}" hidden>
            <div class="modal-card modal-card-sm">
                <div class="modal-head">
                    <h3>Edit Kategori</h3>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('categories.update', $category) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <label class="field">
                            Nama kategori
                            <input name="name" value="{{ old('name', $category->name) }}" required>
                        </label>
                        <label class="checkbox-inline">
                            <input type="checkbox" name="is_active" value="1" @checked($category->is_active)>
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
