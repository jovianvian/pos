@extends('layouts.app')

@section('content')
    <div class="page-header">
        <div>
            <h1>Laporan Penjualan</h1>
            <p>Ringkasan transaksi, pembayaran, dan omzet tenant.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('reports.sales.export', request()->query()) }}">Export CSV</a>
    </div>

    <form method="get" class="filter-bar">
        <div class="form-group">
            <label>Dari Tanggal</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}">
        </div>
        <div class="form-group">
            <label>Sampai Tanggal</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}">
        </div>
        <button class="btn btn-primary" type="submit">Filter</button>
        <a class="btn btn-secondary" href="{{ route('reports.sales') }}">Reset</a>
    </form>

    <div class="stats-grid">
        <div class="stat-card">
            <span>Total Order</span>
            <strong>{{ number_format($summary['orders']) }}</strong>
        </div>
        <div class="stat-card">
            <span>Total Penjualan</span>
            <strong>Rp {{ number_format($summary['sales'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Pajak</span>
            <strong>Rp {{ number_format($summary['tax'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Service Charge</span>
            <strong>Rp {{ number_format($summary['service'], 0, ',', '.') }}</strong>
        </div>
    </div>

    <div class="content-grid two-columns">
        <div class="card">
            <div class="card-header">
                <h2>Transaksi Terbaru</h2>
            </div>
            <div class="table-responsive">
                <table class="data-table" data-smart-table>
                    <thead>
                        <tr>
                            <th class="text-left">Invoice</th>
                            <th>Cabang</th>
                            <th>Kasir</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td class="text-left"><a href="{{ route('orders.show', $order) }}">{{ $order->invoice_number }}</a></td>
                                <td>{{ $order->branch?->name ?? '-' }}</td>
                                <td>{{ $order->cashier?->name ?? '-' }}</td>
                                <td><span class="badge">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span></td>
                                <td>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                                <td>{{ $order->ordered_at?->format('d M Y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="table-empty">Belum ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="table-footer">{{ $orders->links() }}</div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Pembayaran</h2>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-left">Metode</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $payment)
                            <tr>
                                <td class="text-left">{{ $payment->method_name }}</td>
                                <td>Rp {{ number_format($payment->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="table-empty">Belum ada pembayaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
