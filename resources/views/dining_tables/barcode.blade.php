@extends('layouts.app')

@section('content')
    <section class="card barcode-card">
        <div class="row-head">
            <div>
                <h3>Barcode Meja {{ $table->code }}</h3>
                <p class="muted">Cetak label ini dan tempel di meja untuk membuka menu publik restoran.</p>
            </div>
            <div class="action-row">
                <a class="btn btn-secondary" href="{{ route('dining-tables.index') }}">Kembali</a>
                <button class="btn btn-primary" type="button" data-print-page>Cetak QR</button>
            </div>
        </div>

        <div class="barcode-label">
            <div class="barcode-label-head">
                <strong>{{ $tenant->name }}</strong>
                <span>{{ $table->branch?->name ?? '-' }}</span>
            </div>
            <h2>{{ $table->name }}</h2>
            <p class="muted">Kode: {{ $table->code }} | Kapasitas: {{ $table->capacity }} orang</p>
            <div class="barcode-box">
                {!! $qrCodeSvg !!}
            </div>
            <div class="copy-box">
                <label>Link menu publik</label>
                <input value="{{ $publicUrl }}" readonly>
            </div>
            <a class="btn btn-primary" href="{{ $publicUrl }}" target="_blank" rel="noopener">Buka Menu Publik</a>
        </div>
    </section>
@endsection
