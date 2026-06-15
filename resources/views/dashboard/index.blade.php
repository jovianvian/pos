@extends('layouts.app')

@section('content')
    <div class="page-header">
        <div>
            <h1>Dashboard</h1>
            <p>Ringkasan operasional restoran hari ini.</p>
        </div>
    </div>

    <div class="stats-grid">
        <article class="stat-card">
            <span>Total Produk</span>
            <strong>{{ number_format($stats['products']) }}</strong>
        </article>
        <article class="stat-card">
            <span>Total User</span>
            <strong>{{ number_format($stats['users']) }}</strong>
        </article>
        <article class="stat-card">
            <span>Order Hari Ini</span>
            <strong>{{ number_format($stats['orders_today']) }}</strong>
        </article>
        <article class="stat-card">
            <span>Penjualan Hari Ini</span>
            <strong>Rp {{ number_format($stats['sales_today']) }}</strong>
        </article>
    </div>

    <section class="card table-card">
        <h3>Transaksi Terbaru</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th class="text-left">Invoice</th>
                    <th>Status</th>
                    <th>Total</th>
                </tr>
                </thead>
                <tbody>
                @forelse($recentOrders as $order)
                    <tr>
                        <td class="text-left">{{ $order->invoice_number }}</td>
                        <td>{{ $order->status }}</td>
                        <td>Rp {{ number_format($order->grand_total) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="table-empty">Belum ada transaksi.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
