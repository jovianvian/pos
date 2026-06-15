@extends('layouts.app')

@section('title', 'Jurnal Akuntansi')
@section('page_title', 'Jurnal Akuntansi')
@section('page_subtitle', 'Laporan debit kredit dari penjualan, HPP, beban, dan stok')

@section('content')
    <div class="page-actions">
        <a class="btn btn-secondary" href="{{ route('reports.accounting.export', request()->query()) }}">
            Export CSV
        </a>
    </div>

    <form method="GET" class="filter-bar">
        <div class="form-group">
            <label for="date_from">Dari Tanggal</label>
            <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}">
        </div>
        <div class="form-group">
            <label for="date_to">Sampai Tanggal</label>
            <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}">
        </div>
        <div class="filter-actions">
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-secondary" href="{{ route('reports.accounting') }}">Reset</a>
        </div>
    </form>

    <div class="stats-grid">
        <div class="stat-card">
            <span>Penjualan</span>
            <strong>Rp {{ number_format($summary['sales'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>HPP</span>
            <strong>Rp {{ number_format($summary['cogs'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Laba Kotor</span>
            <strong>Rp {{ number_format($summary['gross_profit'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Beban Operasional</span>
            <strong>Rp {{ number_format($summary['expenses'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Stok Masuk</span>
            <strong>Rp {{ number_format($summary['stock_in'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Stok Keluar/Penyesuaian</span>
            <strong>Rp {{ number_format($summary['stock_out'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Laba Bersih Estimasi</span>
            <strong>Rp {{ number_format($summary['net_profit'], 0, ',', '.') }}</strong>
        </div>
        <div class="stat-card">
            <span>Selisih Debit Kredit</span>
            <strong>Rp {{ number_format($summary['balance'], 0, ',', '.') }}</strong>
        </div>
    </div>

    <div class="content-card">
        <div class="card-header">
            <div>
                <h3>Jurnal Debit Kredit</h3>
                <p>Total debit Rp {{ number_format($summary['debit'], 0, ',', '.') }} dan kredit Rp {{ number_format($summary['credit'], 0, ',', '.') }}.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Sumber</th>
                        <th>Referensi</th>
                        <th class="text-left">Keterangan</th>
                        <th>Akun Debit</th>
                        <th>Debit</th>
                        <th>Akun Kredit</th>
                        <th>Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($journalRows as $row)
                        <tr>
                            <td>{{ $row['date'] }}</td>
                            <td><span class="badge badge-primary">{{ $row['source'] }}</span></td>
                            <td>{{ $row['reference'] }}</td>
                            <td class="text-left">{{ $row['description'] }}</td>
                            <td>{{ $row['debit_account'] }}</td>
                            <td>Rp {{ number_format($row['debit'], 0, ',', '.') }}</td>
                            <td>{{ $row['credit_account'] }}</td>
                            <td>Rp {{ number_format($row['credit'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="table-empty">Belum ada data jurnal untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
