@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h3>Daftar Tenant</h3>
                <p class="muted">Pantau tenant SaaS dan status operasionalnya.</p>
            </div>
            <a href="{{ route('tenants.create') }}" class="btn btn-primary">Tambah Tenant</a>
        </div>
        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead><tr><th class="text-left">Nama</th><th>Slug</th><th>Email</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse($tenants as $tenant)
                    <tr>
                        <td class="text-left">
                            <div class="table-title">
                                <strong>{{ $tenant->name }}</strong>
                                <small>Tenant POS</small>
                            </div>
                        </td>
                        <td>{{ $tenant->slug }}</td>
                        <td>{{ $tenant->business_email ?: '-' }}</td>
                        <td><span class="badge {{ $tenant->is_active ? 'badge-success' : 'badge-danger' }}">{{ $tenant->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <form method="post" action="{{ route('tenants.toggle-status', $tenant) }}">
                                @csrf
                                @method('patch')
                                <button class="btn btn-secondary btn-small" type="submit">
                                    {{ $tenant->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="table-empty">Belum ada tenant.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-footer">{{ $tenants->links() }}</div>
    </section>
@endsection
