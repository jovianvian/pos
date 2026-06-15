@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h1>Manajemen User</h1>
                <p class="muted">Kelola owner, admin cabang, kasir, staff dapur, staff gudang, dan viewer tenant.</p>
            </div>
            <button type="button" class="btn btn-primary" data-modal-open="userCreateModal">Tambah User</button>
        </div>

        <form method="get" class="filter-row">
            <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau email">
            <select name="status">
                <option value="">User aktif</option>
                <option value="deleted" @selected($status === 'deleted')>User terhapus</option>
            </select>
            <button class="btn btn-secondary" type="submit">Cari</button>
            <a class="btn btn-secondary" href="{{ route('users.index') }}">Reset</a>
        </form>

        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th class="text-left">User</th>
                        <th>Cabang</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($users as $managedUser)
                    <tr>
                        <td class="text-left">
                            <div class="table-title">
                                <strong>{{ $managedUser->name }}</strong>
                                <small>{{ $managedUser->email }}</small>
                            </div>
                        </td>
                        <td>{{ $managedUser->branch?->name ?: 'Semua cabang' }}</td>
                        <td>
                            <div class="badge-list">
                                @forelse($managedUser->roles as $role)
                                    <span class="badge badge-primary">{{ $role->name }}</span>
                                @empty
                                    <span class="badge badge-neutral">Belum ada role</span>
                                @endforelse
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $managedUser->trashed() ? 'badge-danger' : ($managedUser->is_active ? 'badge-success' : 'badge-neutral') }}">
                                {{ $managedUser->trashed() ? 'Terhapus' : ($managedUser->is_active ? 'Aktif' : 'Nonaktif') }}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                @if($managedUser->trashed())
                                    <form method="post" action="{{ route('users.restore', $managedUser->id) }}">
                                        @csrf
                                        @method('patch')
                                        <button class="btn btn-primary btn-small" type="submit">Restore</button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-secondary btn-small" data-modal-open="userEditModal{{ $managedUser->id }}">Edit</button>
                                    <form method="post" action="{{ route('users.destroy', $managedUser) }}" data-confirm-delete="Nonaktifkan user ini?">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="table-empty">Belum ada user tenant.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">{{ $users->links() }}</div>
    </section>

    <div class="modal-shell" id="userCreateModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h3>Tambah User</h3>
                <button type="button" class="modal-close" data-modal-close>&times;</button>
            </div>
            <form method="post" action="{{ route('users.store') }}">
                @csrf
                <div class="modal-body form-grid">
                    <label class="field">Nama <input name="name" value="{{ old('name') }}" required></label>
                    <label class="field">Email <input type="email" name="email" value="{{ old('email') }}" required></label>
                    <label class="field">Password <input type="password" name="password" required></label>
                    <label class="field">
                        Cabang
                        <select name="branch_id">
                            <option value="">Semua cabang / owner</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="field span-2">
                        <label>Role</label>
                        <div class="checkbox-row">
                            @foreach($roles as $role)
                                <label>
                                    <input type="checkbox" name="role_ids[]" value="{{ $role->id }}">
                                    {{ $role->name }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <label class="checkbox-inline span-2"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
                </div>
                <div class="form-actions modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button class="btn btn-primary" type="submit">Simpan User</button>
                </div>
            </form>
        </div>
    </div>

    @foreach($users->getCollection()->whereNull('deleted_at') as $managedUser)
        <div class="modal-shell" id="userEditModal{{ $managedUser->id }}" hidden>
            <div class="modal-card">
                <div class="modal-head">
                    <h3>Edit User</h3>
                    <button type="button" class="modal-close" data-modal-close>&times;</button>
                </div>
                <form method="post" action="{{ route('users.update', $managedUser) }}">
                    @csrf
                    @method('put')
                    <div class="modal-body form-grid">
                        <label class="field">Nama <input name="name" value="{{ $managedUser->name }}" required></label>
                        <label class="field">Email <input type="email" name="email" value="{{ $managedUser->email }}" required></label>
                        <label class="field">Password Baru <input type="password" name="password" placeholder="Kosongkan jika tidak diganti"></label>
                        <label class="field">
                            Cabang
                            <select name="branch_id">
                                <option value="">Semua</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected($managedUser->branch_id === $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="field span-2">
                            <label>Role</label>
                            <div class="checkbox-row">
                                @foreach($roles as $role)
                                    <label>
                                        <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked($managedUser->roles->contains('id', $role->id))>
                                        {{ $role->name }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <label class="checkbox-inline span-2"><input type="checkbox" name="is_active" value="1" @checked($managedUser->is_active)> Aktif</label>
                    </div>
                    <div class="form-actions modal-actions">
                        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                        <button class="btn btn-primary" type="submit">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
