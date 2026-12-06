@extends('customer.layouts.app')

@section('title', 'Riwayat & Status Reservasi - Lowkey Decoration')

@section('content')
<section class="lk-page-hero">
    <div>
        <span class="lk-eyebrow">DASHBOARD KLIEN</span>
        <h1>Riwayat &amp; Status Reservasi</h1>
        <p>Pantau perkembangan status reservasi dekorasi, rincian paket, dan status verifikasi pembayaran Anda secara real-time.</p>
    </div>
    <a href="{{ route('customer.reservations.create') }}" class="lk-btn lk-btn-primary">
        + Buat Reservasi Baru
    </a>
</section>

<section class="lk-stats-grid" aria-label="Ringkasan Reservasi">
    <div class="lk-stat-box">
        <span>Total Reservasi</span>
        <strong>{{ $stats['total'] }}</strong>
    </div>
    <div class="lk-stat-box">
        <span>Menunggu / Diterima</span>
        <strong>{{ $stats['menunggu'] }}</strong>
    </div>
    <div class="lk-stat-box">
        <span>DP / Lunas / Pengerjaan</span>
        <strong>{{ $stats['aktif'] }}</strong>
    </div>
    <div class="lk-stat-box">
        <span>Acara Selesai</span>
        <strong>{{ $stats['selesai'] }}</strong>
    </div>
</section>

<section class="lk-filter-bar">
    <form action="{{ route('customer.reservations.index') }}" method="GET" class="lk-filter-form">
        <input
            type="text"
            name="search"
            class="lk-input"
            value="{{ request('search') }}"
            placeholder="Cari kode reservasi (RSV-...) atau nama venue...">

        <select name="status" class="lk-select">
            <option value="">Semua Status</option>
            @foreach (['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'dp_dibayar' => 'DP Dibayar', 'lunas' => 'Lunas', 'pengerjaan' => 'Pengerjaan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $key => $label)
                <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="lk-btn lk-btn-gold">Cari</button>

        @if (request()->filled('search') || request()->filled('status'))
            <a href="{{ route('customer.reservations.index') }}" class="lk-btn lk-btn-outline">Reset</a>
        @endif
    </form>
</section>

@if ($reservations->isEmpty())
    <div class="lk-empty-state">
        <h3>Belum Ada Reservasi Dekorasi</h3>
        <p>Anda belum memiliki riwayat reservasi yang tercatat. Jelajahi katalog paket dekorasi kami atau ajukan reservasi tanggal acara impian Anda sekarang.</p>
        <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
            <a href="{{ route('customer.packages') }}" class="lk-btn lk-btn-outline">Lihat Katalog Paket</a>
            <a href="{{ route('customer.reservations.create') }}" class="lk-btn lk-btn-primary">Buat Reservasi Pertama</a>
        </div>
    </div>
@else
    <div style="display: flex; flex-direction: column; gap: 18px;">
        @foreach ($reservations as $res)
            @php
                $verifiedPaid = (float) $res->payments->where('status', 'valid')->sum('amount');
                $pendingPayment = $res->payments->where('status', 'menunggu_verifikasi')->isNotEmpty();
                $mainDetail = $res->details->first();
                $statusLabels = [
                    'menunggu' => 'Menunggu Konfirmasi',
                    'diterima' => 'Diterima (Siap Bayar)',
                    'dp_dibayar' => 'DP Dibayar',
                    'lunas' => 'Lunas',
                    'pengerjaan' => 'Dalam Pengerjaan',
                    'selesai' => 'Selesai',
                    'dibatalkan' => 'Dibatalkan',
                ];
            @endphp
            <article class="lk-panel" style="padding: 22px 24px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 14px;">
                    <div>
                        <span class="lk-eyebrow" style="margin-bottom: 4px;">KODE: {{ $res->reservation_code }}</span>
                        <h2 style="margin: 0; font-size: 22px;">
                            {{ $mainDetail->package->name ?? 'Paket Dekorasi' }}
                            @if ($res->details->count() > 1)
                                <small style="font-size: 13px; font-weight: 500; color: var(--lk-muted);">
                                    (+{{ $res->details->count() - 1 }} add-on)
                                </small>
                            @endif
                        </h2>
                    </div>
                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <span class="lk-status-badge lk-status-{{ $res->status }}">
                            {{ $statusLabels[$res->status] ?? ucfirst($res->status) }}
                        </span>
                        @if ($pendingPayment)
                            <span class="lk-status-badge lk-status-menunggu_verifikasi">Bukti Bayar Dicek</span>
                        @endif
                    </div>
                </div>

                <div class="lk-grid-3" style="gap: 14px; padding: 14px 0; border-top: 1px solid #f0e8df; border-bottom: 1px solid #f0e8df; margin-bottom: 16px; font-size: 13.5px;">
                    <div>
                        <small style="display: block; color: var(--lk-muted); font-size: 11px;">TANGGAL &amp; JAM ACARA</small>
                        <strong>{{ $res->event_date->translatedFormat('d M Y') }}</strong>
                        @if ($res->event_time)
                            <span>• {{ substr($res->event_time, 0, 5) }} WIB</span>
                        @endif
                    </div>
                    <div>
                        <small style="display: block; color: var(--lk-muted); font-size: 11px;">LOKASI VENUE</small>
                        <strong>{{ $res->venue_name ?? '-' }}</strong>
                        <div style="color: var(--lk-muted); font-size: 12.5px;">{{ Str::limit($res->venue_address, 65) }}</div>
                    </div>
                    <div>
                        <small style="display: block; color: var(--lk-muted); font-size: 11px;">TAGIHAN &amp; PEMBAYARAN</small>
                        <strong style="color: var(--lk-forest);">Total: Rp {{ number_format($res->total_amount, 0, ',', '.') }}</strong>
                        <div style="color: var(--lk-muted); font-size: 12.5px;">
                            Terverifikasi: Rp {{ number_format($verifiedPaid, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <span style="font-size: 12.5px; color: var(--lk-muted);">
                        Dibuat pada {{ $res->created_at->translatedFormat('d M Y H:i') }}
                    </span>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <a href="{{ route('customer.reservations.show', $res) }}" class="lk-btn lk-btn-primary">
                            Detail &amp; Pembayaran →
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div style="margin-top: 24px;">
        {{ $reservations->links() }}
    </div>
@endif
@endsection
