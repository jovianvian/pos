@extends('layouts.app')

@section('content')
    <div class="page-header">
        <div>
            <h1>Settings Tenant</h1>
            <p>Pengaturan operasional POS restoran: invoice, stok, pajak, service charge, shift, dan struk.</p>
        </div>
    </div>

    <form method="post" action="{{ route('settings.update') }}" class="card form-card" data-tab-root>
        @csrf
        @method('put')

        <div class="tabs">
            <button type="button" class="tab active" data-tab-target="invoice">Invoice</button>
            <button type="button" class="tab" data-tab-target="pos">POS & Stok</button>
            <button type="button" class="tab" data-tab-target="receipt">Struk</button>
        </div>

        <div data-tab-panel="invoice">
            <div class="form-grid">
                <div class="form-group">
                    <label>Prefix Invoice</label>
                    <input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $setting->invoice_prefix ?? 'INV') }}" required>
                    <p class="muted small">Contoh hasil: INV-00001.</p>
                </div>
                <div class="form-group">
                    <label>Padding Nomor Invoice</label>
                    <input type="number" name="invoice_padding" value="{{ old('invoice_padding', $setting->invoice_padding ?? 5) }}" min="3" max="12" required>
                    <p class="muted small">Jumlah digit nomor invoice otomatis.</p>
                </div>
                <div class="form-group">
                    <label>Pajak Default (%)</label>
                    <input type="number" step="0.01" name="default_tax_rate" value="{{ old('default_tax_rate', $setting->default_tax_rate ?? 0) }}" min="0" max="100" required>
                </div>
                <div class="form-group">
                    <label>Service Charge (%)</label>
                    <input type="number" step="0.01" name="service_charge_rate" value="{{ old('service_charge_rate', $setting->service_charge_rate ?? 0) }}" min="0" max="100" required>
                </div>
            </div>
        </div>

        <div data-tab-panel="pos" hidden>
            <div class="settings-switches">
                <label class="check-row">
                    <input type="checkbox" name="allow_negative_stock" value="1" @checked(old('allow_negative_stock', $setting->allow_negative_stock))>
                    <span>Izinkan stok minus</span>
                </label>
                <label class="check-row">
                    <input type="checkbox" name="enable_service_charge" value="1" @checked(old('enable_service_charge', $setting->enable_service_charge))>
                    <span>Aktifkan service charge</span>
                </label>
                <label class="check-row">
                    <input type="checkbox" name="enable_discount" value="1" @checked(old('enable_discount', $setting->enable_discount))>
                    <span>Aktifkan diskon</span>
                </label>
                <label class="check-row">
                    <input type="checkbox" name="enable_customer_selection" value="1" @checked(old('enable_customer_selection', $setting->enable_customer_selection))>
                    <span>Aktifkan pilihan customer di POS</span>
                </label>
                <label class="check-row">
                    <input type="checkbox" name="require_shift_to_sell" value="1" @checked(old('require_shift_to_sell', $setting->require_shift_to_sell))>
                    <span>Wajib buka shift sebelum transaksi</span>
                </label>
            </div>
        </div>

        <div data-tab-panel="receipt" hidden>
            <div class="form-group">
                <label>Footer Struk</label>
                <textarea name="receipt_footer" rows="4">{{ old('receipt_footer', $setting->receipt_footer) }}</textarea>
                <p class="muted small">Dipakai pada receipt thermal printer dan invoice transaksi.</p>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Simpan Settings</button>
        </div>
    </form>
@endsection
