@extends('layouts.app')

@section('content')
    <div class="page-header">
        <div>
            <h1>Laporan Produk</h1>
            <p>Produk terjual berdasarkan snapshot transaksi.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('reports.products.export') }}">Export CSV</a>
    </div>

    <div class="card table-card">
        <div class="table-responsive">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th class="text-left">Produk</th>
                        <th>Qty Terjual</th>
                        <th>Total Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td class="text-left">{{ $item->name_snapshot }}</td>
                            <td>{{ number_format($item->qty, 2, ',', '.') }}</td>
                            <td>Rp {{ number_format($item->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="table-empty">Belum ada produk terjual.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-footer">{{ $items->links() }}</div>
    </div>
@endsection
