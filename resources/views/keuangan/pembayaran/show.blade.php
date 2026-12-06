@extends('keuangan.layouts.app')

@section('title', 'Detail Pembayaran - Lowkey Decoration')

@section('content')
@php
    $formatRupiah = static fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
    $statusLabels = [
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'valid' => 'Terverifikasi',
        'ditolak' => 'Ditolak',
    ];
    $typeLabels = ['dp' => 'Down Payment (DP)', 'pelunasan' => 'Pelunasan'];
    $statusClass = match ($payment->status) {
        'valid' => 'valid',
        'ditolak' => 'rejected',
        default => 'pending',
    };
    $invoice = $payment->reservation?->reservation_code
        ?? 'PAY-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT);
@endphp

<div class="finance-page-heading payment-page-heading">
    <div>
        <span class="finance-eyebrow">KEUANGAN / PEMBAYARAN / DETAIL</span>
        <h1>Detail Pembayaran</h1>
        <p>Periksa informasi pembayaran dan bukti transfer pelanggan.</p>
    </div>
    <a href="{{ route('keuangan.pembayaran.index') }}" class="payment-back-link">← Kembali ke Pembayaran</a>
</div>

@if (session('success'))
    <div class="payment-alert payment-alert-success" role="status">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="payment-alert payment-alert-error" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="payment-detail-grid">
    <section class="finance-panel payment-detail-main">
        <div class="payment-detail-title-row">
            <div>
                <small>Nomor Invoice / Reservasi</small>
                <h2>{{ $invoice }}</h2>
            </div>
            <span class="payment-status-badge {{ $statusClass }}">{{ $statusLabels[$payment->status] ?? ucfirst($payment->status) }}</span>
        </div>

        <div class="payment-amount-highlight">
            <span>Nominal Pembayaran</span>
            <strong>{{ $formatRupiah($payment->amount) }}</strong>
            <small>{{ $typeLabels[$payment->payment_type] ?? ucfirst($payment->payment_type) }}</small>
        </div>

        <h3 class="payment-section-title">Informasi Pembayaran</h3>
        <dl class="payment-detail-list">
            <div><dt>Nama pelanggan</dt><dd>{{ $payment->user?->name ?? '—' }}</dd></div>
            <div><dt>Email pelanggan</dt><dd>{{ $payment->user?->email ?? '—' }}</dd></div>
            <div><dt>Nama pengirim</dt><dd>{{ $payment->sender_name ?: '—' }}</dd></div>
            <div><dt>Bank / metode transfer</dt><dd>{{ $payment->bank_name ?: '—' }}</dd></div>
            <div><dt>Jenis pembayaran</dt><dd>{{ $typeLabels[$payment->payment_type] ?? ucfirst($payment->payment_type) }}</dd></div>
            <div><dt>Tanggal dikirim</dt><dd>{{ $payment->created_at?->format('d M Y, H:i') ?? '—' }}</dd></div>
            <div><dt>Diverifikasi oleh</dt><dd>{{ $payment->verifier?->name ?? '—' }}</dd></div>
            <div><dt>Waktu verifikasi</dt><dd>{{ $payment->verified_at?->format('d M Y, H:i') ?? '—' }}</dd></div>
        </dl>

        @if ($payment->status === 'ditolak' && $payment->rejection_reason)
            <div class="payment-rejection-note">
                <strong>Alasan penolakan</strong>
                <p>{{ $payment->rejection_reason }}</p>
            </div>
        @endif

        <h3 class="payment-section-title">Informasi Reservasi</h3>
        <dl class="payment-detail-list">
            <div><dt>Kode reservasi</dt><dd>{{ $payment->reservation?->reservation_code ?? '—' }}</dd></div>
            <div><dt>Tanggal acara</dt><dd>{{ $payment->reservation?->event_date?->format('d M Y') ?? '—' }}</dd></div>
            <div><dt>Waktu acara</dt><dd>{{ $payment->reservation?->event_time ?: '—' }}</dd></div>
            <div><dt>Nama venue</dt><dd>{{ $payment->reservation?->venue_name ?: '—' }}</dd></div>
            <div><dt>Total nilai reservasi</dt><dd>{{ $payment->reservation ? $formatRupiah($payment->reservation->total_amount) : '—' }}</dd></div>
        </dl>
    </section>

    <aside class="finance-panel payment-proof-panel">
        <div class="finance-panel-heading">
            <div class="finance-panel-title-wrap">
                <span class="finance-panel-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                </span>
                <div>
                    <h2>Bukti Transfer</h2>
                    <p>Dokumen yang diunggah pelanggan.</p>
                </div>
            </div>
        </div>

        @if ($proofExists && $proofUrl)
            <a href="{{ $proofUrl }}" target="_blank" rel="noopener noreferrer" class="payment-proof-image-link">
                <img src="{{ $proofUrl }}" alt="Bukti transfer {{ $invoice }}" class="payment-proof-image">
            </a>
            <a href="{{ $proofUrl }}" target="_blank" rel="noopener noreferrer" class="payment-open-proof">Buka bukti transfer ukuran penuh ↗</a>
        @else
            <div class="payment-proof-missing">
                <span>▧</span>
                <strong>Bukti transfer tidak ditemukan</strong>
                <small>Periksa file pada storage public dan nilai kolom proof_image.</small>
            </div>
        @endif

        @if ($payment->status === 'menunggu_verifikasi')
            <div class="payment-review-actions">
                <form method="POST" action="{{ route('keuangan.pembayaran.verify', $payment) }}" onsubmit="return confirm('Verifikasi pembayaran ini dan catat sebagai pemasukan?')">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="payment-verify-button">✓ Verifikasi Pembayaran</button>
                </form>

                <form method="POST" action="{{ route('keuangan.pembayaran.reject', $payment) }}" class="payment-reject-form">
                    @csrf
                    @method('PATCH')
                    <label for="rejection_reason">Alasan penolakan</label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3" maxlength="1000" required placeholder="Jelaskan alasan pembayaran ditolak..."></textarea>
                    <button type="submit" class="payment-reject-button" onclick="return confirm('Tolak pembayaran ini?')">Tolak Pembayaran</button>
                </form>
            </div>
        @elseif ($payment->status === 'valid')
            <div class="payment-processed-note success">Pembayaran sudah diverifikasi.{{ $payment->transaction ? ' Transaksi pemasukan telah tercatat.' : '' }}</div>
        @else
            <div class="payment-processed-note rejected">Pembayaran ini telah ditolak.</div>
        @endif
    </aside>
</div>
@endsection
