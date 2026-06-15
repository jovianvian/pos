@extends('layouts.app')

@section('content')
    <div class="row-head">
        <div>
            <h1>Shift Kasir</h1>
            <p class="muted">Buka dan tutup shift untuk menjaga rekonsiliasi kas.</p>
        </div>
        <a href="{{ route('pos.index') }}" class="btn btn-primary">Masuk POS</a>
    </div>

    <section class="card">
        <h3>Buka Shift Baru</h3>
        <form method="post" action="{{ route('shifts.open') }}" class="shift-open-box" id="shiftOpenForm">
            @csrf
            <input type="hidden" name="verification_auth_photo" id="verificationPhoto">
            <input type="hidden" name="verification_method" value="face">

            <div class="shift-form-row">
                <div class="field shift-form-row__branch">
                    <label>Cabang</label>
                    <select name="branch_id" class="input" required>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field shift-form-row__cash">
                    <label>Modal awal kas</label>
                    <input type="number" name="opening_cash" class="input" min="0" step="100" value="0">
                </div>
                <div class="form-actions shift-form-row__actions">
                    <button type="button" class="btn btn-secondary" id="startShiftVerification">Scan Muka</button>
                    <button type="submit" class="btn btn-primary" id="submitShift">Buka Shift</button>
                </div>
            </div>

            <div class="verification-preview" id="verificationPreview" hidden>
                <img src="" id="verificationImg" class="verification-preview__image">
                <p class="small muted">Foto verifikasi terekam.</p>
            </div>
        </form>
    </section>

    <section class="card table-card">
        <h3>Riwayat Shift</h3>
        <div class="table-wrap">
            <table class="data-table" data-smart-table>
                <thead>
                    <tr>
                        <th>Cabang</th>
                        <th class="text-left">Kasir</th>
                        <th>Verifikasi</th>
                        <th>Dibuka</th>
                        <th>Status</th>
                        <th>Total Sales</th>
                        <th>Modal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($shifts as $shift)
                        <tr>
                            <td>{{ $shift->branch?->name }}</td>
                            <td class="text-left">{{ $shift->cashier?->name }}</td>
                            <td>
                                <div class="table-actions">
                                    @if($shift->verification_auth_photo)
                                        <div title="Foto Buka Shift">
                                            <a href="{{ $shift->verification_auth_photo }}" target="_blank" rel="noopener noreferrer">
                                                <img src="{{ $shift->verification_auth_photo }}" class="verification-thumb verification-thumb--open" alt="Foto buka shift">
                                            </a>
                                        </div>
                                    @endif
                                    @if($shift->verification_close_photo)
                                        <div title="Foto Tutup Shift">
                                            <a href="{{ $shift->verification_close_photo }}" target="_blank" rel="noopener noreferrer">
                                                <img src="{{ $shift->verification_close_photo }}" class="verification-thumb verification-thumb--close" alt="Foto tutup shift">
                                            </a>
                                        </div>
                                    @endif
                                    @if(!$shift->verification_auth_photo && !$shift->verification_close_photo)
                                        <span class="muted small">N/A</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $shift->opened_at?->format('d M Y H:i') }}</td>
                            <td><span class="badge {{ $shift->status === 'open' ? 'badge-success' : 'badge-neutral' }}">{{ $shift->status }}</span></td>
                            <td>Rp {{ number_format($shift->total_sales, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($shift->opening_cash, 0, ',', '.') }}</td>
                            <td>
                                @if($shift->status === 'open' && $shift->cashier_id === auth()->id())
                                    <form method="post" action="{{ route('shifts.close', $shift) }}" class="table-actions shift-close-form" data-opening-photo="{{ $shift->verification_auth_photo }}">
                                        @csrf
                                        <input type="hidden" name="verification_close_photo" class="close-photo-input">
                                        <input type="number" name="actual_cash" class="input compact-input" min="0" step="100" placeholder="Kas aktual" required>
                                        <button type="button" class="btn btn-secondary btn-small start-close-verification">Scan & Tutup</button>
                                        <button type="submit" class="btn btn-primary btn-small hidden-submit" hidden>Simpan</button>
                                    </form>
                                @else
                                    <span class="muted small">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="table-empty">Belum ada shift.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="camera-scan-modal" id="cameraScanModal" hidden>
        <div class="camera-scan-card">
            <div class="row-head compact">
                <div>
                    <h3 id="cameraModalTitle">Verifikasi Muka</h3>
                    <p class="muted small" id="cameraModalDesc">Arahkan wajah ke kamera dan klik tombol di bawah untuk ambil foto.</p>
                </div>
                <button type="button" class="btn btn-secondary btn-small" id="cameraScanClose">Tutup</button>
            </div>
            <div class="camera-scan-frame">
                <video id="cameraScanVideo" class="camera-scan-video" autoplay playsinline muted></video>
                <div class="camera-scan-guide" id="cameraScanGuide" aria-hidden="true" hidden></div>
                <canvas id="cameraCanvas" class="camera-scan-canvas" hidden></canvas>
            </div>
            <p class="camera-scan-status" id="cameraScanStatus">Menunggu akses kamera...</p>
            <div id="cameraActionArea" class="camera-action-area" hidden>
                <button type="button" class="btn btn-primary w-full" id="capturePhotoButton">Ambil Foto Verifikasi</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/face-api.min.js') }}"></script>
    <script src="{{ asset('js/face-verification.js') }}"></script>
    <script src="{{ asset('js/pages/shifts.js') }}"></script>
@endpush
