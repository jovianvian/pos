@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h1>Role Permissions</h1>
                <p class="muted">Khusus super admin. Atur permission setiap role tanpa mengubah kode aplikasi.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="text-left">Role</th>
                        <th class="text-left">Permission</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                        <tr>
                            <td class="text-left">
                                <div class="table-title">
                                    <strong>{{ $role->name }}</strong>
                                    <small>{{ $role->tenant_id ? 'Tenant #'.$role->tenant_id : 'Platform' }} | {{ $role->code }}</small>
                                </div>
                            </td>
                            <td class="text-left">
                                <form id="rolePermissionForm{{ $role->id }}" method="post" action="{{ route('platform.permissions.update', $role) }}">
                                    @csrf
                                    @method('put')
                                    <div class="permission-grid">
                                        @foreach($permissions as $permission)
                                            <label class="permission-chip">
                                                <input type="checkbox" name="permission_ids[]" value="{{ $permission->id }}" @checked($role->permissions->contains('id', $permission->id))>
                                                <span>{{ $permission->code }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </form>
                            </td>
                            <td>
                                <button class="btn btn-primary btn-small" form="rolePermissionForm{{ $role->id }}" type="submit">Simpan</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="table-empty">Belum ada role.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
