@extends('layouts.app')

@section('content')
    <section class="card table-card">
        <div class="row-head">
            <div>
                <h1>Activity Logs</h1>
                <p class="muted">Jejak aktivitas user: siapa, kapan, route, method, dan input aman yang dikirim.</p>
            </div>
        </div>

        <form method="get" class="filter-row">
            <input type="search" name="search" value="{{ $search }}" placeholder="Cari user, event, route, path">
            <button class="btn btn-secondary" type="submit">Cari</button>
            <a class="btn btn-secondary" href="{{ route('platform.activity-logs.index') }}">Reset</a>
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="text-left">Waktu</th>
                        <th>User</th>
                        <th>Event</th>
                        <th>Route</th>
                        <th>IP</th>
                        <th class="text-left">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-left">
                                <div class="table-title">
                                    <strong>{{ $log->created_at?->format('d M Y H:i:s') }}</strong>
                                    <small>{{ $log->tenant?->name ?? 'Platform' }}</small>
                                </div>
                            </td>
                            <td>{{ $log->user?->name ?? 'Guest/System' }}</td>
                            <td><span class="badge badge-primary">{{ $log->event }}</span></td>
                            <td>
                                <div class="table-title">
                                    <strong>{{ $log->method }} {{ $log->route_name ?: '-' }}</strong>
                                    <small>{{ $log->path }}</small>
                                </div>
                            </td>
                            <td>{{ $log->ip_address ?: '-' }}</td>
                            <td class="text-left"><code>{{ json_encode($log->properties, JSON_UNESCAPED_UNICODE) }}</code></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="table-empty">Belum ada activity log.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">{{ $logs->links() }}</div>
    </section>
@endsection
