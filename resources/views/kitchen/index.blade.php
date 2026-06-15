@extends('layouts.app')

@php
    $voiceLang = str_replace('_', '-', app()->getLocale());
    $voiceUi = str_starts_with(strtolower(app()->getLocale()), 'en')
        ? [
            'title' => 'Kitchen Voice',
            'subtitle' => 'Click activate once, then new orders will be read automatically.',
            'enable' => 'Activate Voice',
            'read' => 'Read Visible Orders',
            'replay' => 'Replay Voice',
            'stop' => 'Stop',
            'status' => 'Voice is inactive.',
        ]
        : [
            'title' => 'Suara Dapur',
            'subtitle' => 'Klik aktifkan sekali, lalu order baru akan dibacakan otomatis.',
            'enable' => 'Aktifkan Suara',
            'read' => 'Baca Order Tampil',
            'replay' => 'Baca Ulang',
            'stop' => 'Hentikan',
            'status' => 'Suara belum aktif.',
        ];

    $statusTabs = [
        'active' => 'Aktif',
        'pending' => 'Baru',
        'preparing' => 'Diproses',
        'ready' => 'Siap',
        'served' => 'Selesai',
    ];

    $statusBadges = [
        'pending' => 'badge-neutral',
        'preparing' => 'badge-primary',
        'ready' => 'badge-success',
        'served' => 'badge-success',
    ];

    $nextActions = [
        'pending' => ['status' => 'preparing', 'label' => 'Mulai Proses'],
        'preparing' => ['status' => 'ready', 'label' => 'Tandai Siap'],
        'ready' => ['status' => 'served', 'label' => 'Selesai / Antar'],
    ];
@endphp

@section('content')
    <div class="row-head">
        <div>
            <h1>Kitchen Display</h1>
            <p class="muted">Pantau antrean pesanan dan alur dapur restoran.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('pos.index') }}">Kembali ke POS</a>
    </div>

    <div class="tabs">
        @foreach($statusTabs as $tabStatus => $label)
            <a class="tab-link {{ $status === $tabStatus ? 'active' : '' }}" href="{{ route('kitchen.index', ['status' => $tabStatus]) }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <section class="kitchen-voice-panel" data-kitchen-voice data-feed-url="{{ route('kitchen.orders.feed', ['status' => $status]) }}" data-current-status="{{ $status }}" data-voice-lang="{{ $voiceLang }}">
        <div class="kitchen-voice-copy">
            <strong>{{ $voiceUi['title'] }}</strong>
            <p>{{ $voiceUi['subtitle'] }}</p>
        </div>
        <div class="kitchen-voice-actions">
            <button type="button" class="btn btn-primary btn-small" data-kitchen-voice-enable>{{ $voiceUi['enable'] }}</button>
            <button type="button" class="btn btn-secondary btn-small" data-kitchen-voice-read>{{ $voiceUi['read'] }}</button>
            <button type="button" class="btn btn-danger btn-small" data-kitchen-voice-stop>{{ $voiceUi['stop'] }}</button>
        </div>
        <small class="kitchen-voice-status" data-kitchen-voice-status>{{ $voiceUi['status'] }}</small>
    </section>

    <section class="kitchen-grid">
        @forelse($orders as $order)
            <article class="kitchen-card {{ $order->kitchen_status === 'pending' ? 'is-new-order' : '' }}" data-kitchen-order-card data-order-id="{{ $order->id }}" data-order-status="{{ $order->kitchen_status }}" data-order-updated="{{ optional($order->updated_at)->toIso8601String() }}" data-tts-text="{{ $order->speech_text }}">
                <div class="kitchen-card-head">
                    <div>
                        <strong>#{{ $order->queue_number }}</strong>
                        <p>{{ $order->invoice_number }}</p>
                    </div>
                    <span class="badge {{ $statusBadges[$order->kitchen_status] ?? 'badge-neutral' }}">
                        {{ ucfirst($order->kitchen_status) }}
                    </span>
                </div>

                <div class="kitchen-meta">
                    <span>{{ ucfirst(str_replace('_', ' ', $order->service_mode)) }}</span>
                    <span>{{ $order->branch?->name }}</span>
                    @if($order->diningTable)
                        <span>Meja {{ $order->diningTable->code }}</span>
                    @endif
                    <span>{{ $order->ordered_at?->format('H:i') }}</span>
                </div>

                <div class="kitchen-items">
                    @foreach($order->items as $item)
                        <div class="kitchen-item-line">
                            <strong>{{ rtrim(rtrim(number_format($item->qty, 2, '.', ''), '0'), '.') }}x</strong>
                            <span>
                                {{ $item->name_snapshot }}
                                @if($item->modifiers->isNotEmpty())
                                    <small>+ {{ $item->modifiers->pluck('name_snapshot')->implode(', ') }}</small>
                                @endif
                                @if($item->notes)
                                    <small>Catatan: {{ $item->notes }}</small>
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>

                @if($order->notes)
                    <div class="kitchen-note">{{ $order->notes }}</div>
                @endif

                <div class="kitchen-actions">
                    <a class="btn btn-secondary btn-small" href="{{ route('orders.show', $order) }}">Receipt</a>
                    <button type="button" class="btn btn-secondary btn-small" data-kitchen-voice-speak>{{ $voiceUi['replay'] }}</button>
                    @if(isset($nextActions[$order->kitchen_status]))
                        <form method="post" action="{{ route('kitchen.orders.update-status', $order) }}">
                            @csrf
                            @method('patch')
                            <input type="hidden" name="kitchen_status" value="{{ $nextActions[$order->kitchen_status]['status'] }}">
                            <button type="submit" class="btn btn-primary btn-small">{{ $nextActions[$order->kitchen_status]['label'] }}</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty-state">Tidak ada order pada status ini.</div>
        @endforelse
    </section>

    {{ $orders->links() }}
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/kitchen-voice.js') }}"></script>
@endpush
