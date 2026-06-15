@extends('layouts.app')

@section('content')
    <div class="row-head">
        <div>
            <h1>Receipt</h1>
            <p class="muted">{{ $order->invoice_number }} - Antrean #{{ $order->queue_number }}</p>
        </div>
        <button type="button" class="btn btn-primary" data-print-page>Print Receipt</button>
    </div>

    <section class="receipt-shell">
        <div class="receipt-card">
            <div class="receipt-center">
                <h2>{{ config('app.name') }}</h2>
                <p>{{ $order->branch?->name }}</p>
                <p>{{ $order->branch?->address }}</p>
            </div>

            <div class="receipt-meta">
                <div><span>Invoice</span><strong>{{ $order->invoice_number }}</strong></div>
                <div><span>Tanggal</span><strong>{{ $order->ordered_at?->format('d/m/Y H:i') }}</strong></div>
                <div><span>Kasir</span><strong>{{ $order->cashier?->name ?? 'QR Meja' }}</strong></div>
                <div><span>Layanan</span><strong>{{ ucfirst(str_replace('_', ' ', $order->service_mode)) }}</strong></div>
                <div><span>Status Dapur</span><strong>{{ ucfirst($order->kitchen_status) }}</strong></div>
                @if($order->diningTable)
                    <div><span>Meja</span><strong>{{ $order->diningTable->code }}</strong></div>
                @endif
                @if($order->tableSession)
                    <div><span>Sesi Meja</span><strong>#{{ $order->tableSession->id }}</strong></div>
                @endif
            </div>

            @if($order->notes)
                <div class="receipt-note">{{ $order->notes }}</div>
            @endif

            <div class="receipt-lines">
                @foreach($order->items as $item)
                    <div class="receipt-line">
                        <div>
                            <strong>{{ $item->name_snapshot }}</strong>
                            <small>{{ $item->qty }} x Rp {{ number_format($item->price, 0, ',', '.') }}</small>
                            @foreach($item->modifiers as $modifier)
                                <small>+ {{ $modifier->name_snapshot }} (Rp {{ number_format($modifier->price_delta, 0, ',', '.') }})</small>
                            @endforeach
                            @if($item->notes)
                                <small>Catatan: {{ $item->notes }}</small>
                            @endif
                        </div>
                        <span>Rp {{ number_format($item->total, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <div class="receipt-total">
                <div><span>Subtotal</span><strong>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</strong></div>
                <div><span>Pajak</span><strong>Rp {{ number_format($order->tax_total, 0, ',', '.') }}</strong></div>
                <div><span>Service</span><strong>Rp {{ number_format($order->service_charge_total, 0, ',', '.') }}</strong></div>
                <div class="grand"><span>Total</span><strong>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong></div>
                <div><span>Dibayar</span><strong>Rp {{ number_format($order->paid_total, 0, ',', '.') }}</strong></div>
                <div><span>Kembali</span><strong>Rp {{ number_format($order->change_amount, 0, ',', '.') }}</strong></div>
            </div>

            <div class="receipt-payments">
                @foreach($order->payments as $payment)
                    <div>
                        <span>{{ $payment->paymentMethod?->name ?? 'Payment' }}</span>
                        <strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong>
                    </div>
                @endforeach
            </div>

            @if(in_array($order->status, ['pending', 'partially_paid'], true))
                <form class="receipt-payment-form" method="post" action="{{ route('orders.mark-paid', $order) }}">
                    @csrf
                    <h3>Selesaikan Pembayaran</h3>
                    <label>
                        Metode Pembayaran
                        <select name="payment_method_id" required>
                            @foreach($paymentMethods as $method)
                                <option value="{{ $method->id }}">{{ $method->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Nominal Diterima
                        <input type="number" name="amount_paid" min="{{ (float) $order->grand_total }}" step="100" value="{{ (float) $order->grand_total }}" required>
                    </label>
                    <button type="submit" class="btn btn-primary">Tandai Lunas</button>
                </form>
            @endif

            @if($settings?->receipt_footer)
                <p class="receipt-footer">{{ $settings->receipt_footer }}</p>
            @endif
        </div>
    </section>
@endsection
