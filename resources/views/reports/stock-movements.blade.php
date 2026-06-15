@extends('layouts.app')

@section('content')
    <div class="page-header">
        <div>
            <h1>Laporan Pergerakan Stok</h1>
            <p>Audit trail stok masuk, keluar, penjualan, dan penyesuaian.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('reports.stock-movements.export') }}">Export CSV</a>
    </div>

    <div class="card table-card">
        <div class="table-responsive">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Cabang</th>
                        <th class="text-left">Produk</th>
                        <th>Tipe</th>
                        <th>Qty</th>
                        <th>Referensi</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $movement)
                        <tr>
                            <td>{{ $movement->created_at?->format('d M Y H:i') }}</td>
                            <td>{{ $movement->branch?->name ?? '-' }}</td>
                            <td class="text-left">{{ $movement->product?->name ?? '-' }}</td>
                            <td><span class="badge">{{ str_replace('_', ' ', $movement->movement_type) }}</span></td>
                            <td>{{ number_format($movement->qty, 2, ',', '.') }}</td>
                            <td>{{ $movement->reference_type ?? '-' }}</td>
                            <td>{{ $movement->creator?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="table-empty">Belum ada pergerakan stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-footer">{{ $movements->links() }}</div>
    </div>
@endsection
