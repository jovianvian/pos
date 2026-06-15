@extends('layouts.app')

@section('content')
    <div class="page-header">
        <div>
            <h1>Keamanan Passkey</h1>
            <p>Daftarkan fingerprint, Face ID, Windows Hello, atau security key untuk login tanpa password.</p>
        </div>
    </div>

    <div class="two-columns">
        <section class="card">
            <h2>Tambah Passkey</h2>
            <p class="muted">Gunakan perangkat pribadi. Passkey tersimpan aman di device, browser profile, atau password manager yang kamu pilih.</p>

            <div class="form-stack">
                <label for="passkeyName">Nama Passkey</label>
                <input id="passkeyName" type="text" value="{{ auth()->user()->name }} - {{ now()->format('d M Y') }}" maxlength="80">

                <button
                    type="button"
                    class="btn btn-primary"
                    id="passkeyRegisterButton"
                    data-options-url="{{ route('passkeys.register.options') }}"
                    data-verify-url="{{ route('passkeys.register.verify') }}"
                >
                    Tambah Passkey
                </button>
                <div class="passkey-status" id="passkeyRegisterStatus" hidden></div>
            </div>
        </section>

        <section class="card">
            <h2>Passkey Aktif</h2>
            @forelse($passkeys as $passkey)
                <div class="passkey-item">
                    <div>
                        <strong>{{ $passkey->name }}</strong>
                        <small>
                            Dibuat {{ $passkey->created_at?->format('d M Y H:i') }}
                            @if($passkey->last_used_at)
                                | terakhir dipakai {{ $passkey->last_used_at->format('d M Y H:i') }}
                            @endif
                        </small>
                    </div>
                    <form method="post" action="{{ route('passkeys.destroy', $passkey) }}" data-confirm-delete="Hapus passkey ini?">
                        @csrf
                        @method('delete')
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>
                </div>
            @empty
                <div class="empty-state">Belum ada passkey terdaftar.</div>
            @endforelse
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/passkeys.js') }}"></script>
@endpush
