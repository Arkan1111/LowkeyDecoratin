@extends('keuangan.layouts.app')

@section('title', 'Mengelola Pembayaran - Lowkey Decoration')

@section('content')
@php
    $formatRupiah = static fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');

    $statusLabels = [
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'valid' => 'Terverifikasi',
        'ditolak' => 'Ditolak',
    ];

    $typeLabels = [
        'dp' => 'Down Payment (DP)',
        'pelunasan' => 'Pelunasan',
    ];
@endphp

<div class="finance-page-heading payment-page-heading">
    <div>
        <span class="finance-eyebrow">KEUANGAN / TRANSAKSI</span>
        <h1>Mengelola Pembayaran</h1>
        <p>Periksa bukti transfer, verifikasi pembayaran, dan pantau status transaksi pelanggan.</p>
    </div>
    <a href="{{ route('keuangan.dashboard') }}" class="payment-back-link">← Kembali ke Dashboard</a>
</div>

@if (session('success'))
    <div class="payment-alert payment-alert-success" role="status">{{ session('success') }}</div>
@endif

@if ($errors->has('payment'))
    <div class="payment-alert payment-alert-error" role="alert">{{ $errors->first('payment') }}</div>
@endif

<section class="payment-summary-grid" aria-label="Ringkasan pembayaran">
    <article class="payment-summary-card">
        <span class="payment-summary-icon gold">⌑</span>
        <div>
            <small>Total Transaksi</small>
            <strong>{{ number_format($summary['total_count']) }}</strong>
            <span>{{ $formatRupiah($summary['total_amount']) }} nilai pembayaran</span>
        </div>
    </article>
    <article class="payment-summary-card">
        <span class="payment-summary-icon orange">◷</span>
        <div>
            <small>Menunggu Verifikasi</small>
            <strong>{{ number_format($summary['pending_count']) }}</strong>
            <span>{{ $formatRupiah($summary['pending_amount']) }} perlu diperiksa</span>
        </div>
    </article>
    <article class="payment-summary-card">
        <span class="payment-summary-icon green">✓</span>
        <div>
            <small>Pembayaran Valid</small>
            <strong>{{ number_format($summary['valid_count']) }}</strong>
            <span>{{ $formatRupiah($summary['valid_amount']) }} terverifikasi</span>
        </div>
    </article>
    <article class="payment-summary-card">
        <span class="payment-summary-icon muted">×</span>
        <div>
            <small>Pembayaran Ditolak</small>
            <strong>{{ number_format($summary['rejected_count']) }}</strong>
            <span>Perlu pelanggan melakukan tindak lanjut</span>
        </div>
    </article>
</section>

<section class="finance-panel payment-list-panel">
    <div class="finance-panel-heading payment-list-heading">
        <div class="finance-panel-title-wrap">
            <span class="finance-panel-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.8" y="5" width="18.4" height="14" rx="2"/><path d="M3 9h18m-14 5h4"/></svg>
            </span>
            <div>
                <h2>Daftar Pembayaran</h2>
                <p>Seluruh transaksi pembayaran yang tercatat pada sistem.</p>
            </div>
        </div>
        <span class="payment-count-label">{{ $payments->total() }} transaksi ditemukan</span>
    </div>

    <form method="GET" action="{{ route('keuangan.pembayaran.index') }}" class="payment-filter-form">
        <label class="payment-search-field">
            <span aria-hidden="true">⌕</span>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari invoice, pelanggan, atau pengirim...">
        </label>

        <select name="status" aria-label="Filter status">
            <option value="">Semua Status</option>
            @foreach ($statusLabels as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="payment_type" aria-label="Filter jenis pembayaran">
            <option value="">Semua Jenis</option>
            @foreach ($typeLabels as $value => $label)
                <option value="{{ $value }}" @selected(($filters['payment_type'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <input type="month" name="month" value="{{ $filters['month'] ?? '' }}" aria-label="Filter bulan pembayaran">

        <button type="submit" class="payment-filter-button">Terapkan Filter</button>
        <a href="{{ route('keuangan.pembayaran.index') }}" class="payment-reset-button">Reset</a>
    </form>

    <div class="finance-table-wrap payment-table-wrap">
        <table class="finance-table payment-table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Pelanggan</th>
                    <th>Jenis Pembayaran</th>
                    <th>Tanggal Acara</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    @php
                        $statusClass = match ($payment->status) {
                            'valid' => 'valid',
                            'ditolak' => 'rejected',
                            default => 'pending',
                        };

                        $invoice = $payment->reservation?->reservation_code
                            ?? 'PAY-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT);
                    @endphp
                    <tr>
                        <td><span class="finance-invoice">{{ $invoice }}</span></td>
                        <td>
                            <div class="finance-customer-cell">
                                <span class="finance-initial">{{ strtoupper(substr($payment->user?->name ?? 'P', 0, 1)) }}</span>
                                <span>{{ $payment->user?->name ?? 'Pengguna tidak ditemukan' }}</span>
                            </div>
                        </td>
                        <td>{{ $typeLabels[$payment->payment_type] ?? ucfirst($payment->payment_type) }}</td>
                        <td>{{ $payment->reservation?->event_date?->format('d M Y') ?? '—' }}</td>
                        <td class="finance-amount">{{ $formatRupiah($payment->amount) }}</td>
                        <td><span class="payment-status-badge {{ $statusClass }}">{{ $statusLabels[$payment->status] ?? ucfirst($payment->status) }}</span></td>
                        <td><a href="{{ route('keuangan.pembayaran.show', $payment) }}" class="payment-detail-link">Detail →</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="payment-empty-cell">
                            <strong>Belum ada pembayaran yang sesuai.</strong>
                            <span>Coba ubah kata kunci atau filter pencarian.</span>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="payment-pagination">
        <span>Menampilkan {{ $payments->firstItem() ?? 0 }}–{{ $payments->lastItem() ?? 0 }} dari {{ $payments->total() }} transaksi</span>
        {{ $payments->links() }}
    </div>
</section>
@endsection
