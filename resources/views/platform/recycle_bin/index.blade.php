@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h1>Recycle Bin</h1>
                <p class="muted">Khusus super admin. Lihat dan restore data soft-deleted dari model utama.</p>
            </div>
        </div>

        <form method="get" class="filter-row">
            <select name="type">
                @foreach($types as $itemType)
                    <option value="{{ $itemType }}" @selected($type === $itemType)>{{ str_replace('_', ' ', ucfirst($itemType)) }}</option>
                @endforeach
            </select>
            <button class="btn btn-secondary" type="submit">Tampilkan</button>
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th class="text-left">Data</th>
                        <th>Tenant</th>
                        <th>Dihapus Pada</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        <tr>
                            <td>{{ $record['id'] }}</td>
                            <td class="text-left">
                                <div class="table-title">
                                    <strong>{{ $record['label'] }}</strong>
                                    <small>{{ $type }}</small>
                                </div>
                            </td>
                            <td>{{ $record['tenant_id'] ?: 'Platform' }}</td>
                            <td>{{ $record['deleted_at']?->format('d M Y H:i:s') }}</td>
                            <td>
                                <form method="post" action="{{ route('platform.recycle-bin.restore', [$type, $record['id']]) }}">
                                    @csrf
                                    @method('patch')
                                    <button class="btn btn-primary btn-small" type="submit">Restore</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Tidak ada data terhapus untuk tipe ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
