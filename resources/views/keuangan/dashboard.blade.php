@extends('keuangan.layouts.app')

@section('title', 'Dashboard Keuangan - Lowkey Decoration')

@section('content')
@php
    $formatRupiah = static fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
@endphp

<div class="finance-page-heading">
    <div>
        <span class="finance-eyebrow">KEUANGAN / RINGKASAN</span>
        <h1>Dashboard Keuangan</h1>
        <p>Ringkasan pembayaran dan aktivitas keuangan Lowkey Decoration.</p>
    </div>

    <form method="GET" action="{{ route('keuangan.dashboard') }}" class="finance-period-form">
        <label class="finance-period-label" for="financeMonth">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2" />
                <path d="M7 3v4m10-4v4M3 10h18" />
            </svg>
            <input
                type="month"
                name="month"
                id="financeMonth"
                value="{{ $selectedMonth }}"
                aria-label="Pilih periode dashboard"
                onchange="this.form.submit()"
            >
        </label>
    </form>
</div>

{{-- STATISTICS --}}
<section class="finance-stats-grid" aria-label="Ringkasan keuangan">
    @foreach ($stats as $stat)
        <article class="finance-stat-card">
            <div class="finance-stat-icon {{ $stat['tone'] }}">
                @if ($stat['icon'] === 'wallet')
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.8" y="5" width="18.4" height="14" rx="2"/><path d="M3 9h18m-5 5h.01M7 5V3m10 2V3"/></svg>
                @elseif ($stat['icon'] === 'clock')
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                @elseif ($stat['icon'] === 'check')
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>
                @else
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M7 6V4h10v2m-14 4h18m-12 4h6"/></svg>
                @endif
            </div>
            <div class="finance-stat-content">
                <span class="finance-stat-label">{{ $stat['label'] }}</span>
                <strong>{{ $stat['value'] }}</strong>
                <small>{{ $stat['note'] }}</small>
            </div>
        </article>
    @endforeach
</section>

{{-- PAYMENT TABLE + PETTY CASH --}}
<section class="finance-main-grid">
    <article class="finance-panel finance-payment-panel" id="pembayaran">
        <div class="finance-panel-heading">
            <div class="finance-panel-title-wrap">
                <span class="finance-panel-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.8" y="5" width="18.4" height="14" rx="2"/><path d="M3 9h18m-14 5h4"/></svg>
                </span>
                <div>
                    <h2>Pembayaran Terbaru</h2>
                    <p>Daftar transaksi pembayaran pelanggan.</p>
                </div>
            </div>
            <a href="{{ url('/keuangan/pembayaran') }}" class="finance-text-link">Lihat Semua <span>→</span></a>
        </div>

        <div class="finance-table-wrap">
            <table class="finance-table">
                <thead>
                    <tr>
                        <th>Kode Reservasi</th>
                        <th>Pelanggan</th>
                        <th>Tanggal Acara</th>
                        <th>Nominal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentPayments as $payment)
                        @php
                            $customerName = $payment->user?->name ?? 'Pelanggan';
                            $initial = mb_strtoupper(mb_substr($customerName, 0, 1));

                            [$statusLabel, $statusClass] = match ($payment->status) {
                                'valid' => $payment->payment_type === 'pelunasan'
                                    ? ['Lunas', 'paid']
                                    : ['DP Diterima', 'partial'],
                                'ditolak' => ['Ditolak', 'rejected'],
                                default => ['Menunggu Verifikasi', 'pending'],
                            };
                        @endphp
                        <tr class="finance-search-item">
                            <td>
                                <span class="finance-invoice">
                                    {{ $payment->reservation?->reservation_code ?? 'PAY-' . str_pad($payment->id, 4, '0', STR_PAD_LEFT) }}
                                </span>
                            </td>
                            <td>
                                <div class="finance-customer-cell">
                                    <span class="finance-initial">{{ $initial }}</span>
                                    <span>{{ $customerName }}</span>
                                </div>
                            </td>
                            <td>{{ $payment->reservation?->event_date?->format('d M Y') ?? '-' }}</td>
                            <td class="finance-amount">{{ $formatRupiah($payment->amount) }}</td>
                            <td>
                                <span class="finance-status {{ $statusClass }}">{{ $statusLabel }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="finance-empty-state">Belum ada transaksi pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="finance-panel-footnote">Menampilkan {{ $recentPayments->count() }} pembayaran terbaru dari database.</p>
    </article>

    <article class="finance-panel finance-petty-panel" id="kas-kecil">
        <div class="finance-panel-heading">
            <div class="finance-panel-title-wrap">
                <span class="finance-panel-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 9h18m-13 5h4m5-2h.01M7 5V3m10 2V3"/></svg>
                </span>
                <div>
                    <h2>Kas Kecil Terbaru</h2>
                    <p>Pengeluaran operasional terakhir.</p>
                </div>
            </div>
            <a href="{{ url('/keuangan/kas-kecil') }}" class="finance-text-link">Lihat Semua <span>→</span></a>
        </div>

        <div class="finance-petty-list">
            @forelse ($recentExpenses as $item)
                @php
                    $expenseTitle = $item->description ?: $item->category;
                    $expenseInitial = mb_strtoupper(mb_substr($expenseTitle ?: 'K', 0, 1));
                @endphp
                <div class="finance-petty-item finance-search-item">
                    <span class="finance-petty-avatar">{{ $expenseInitial }}</span>
                    <div class="finance-petty-description">
                        <strong>{{ $expenseTitle }}</strong>
                        <small>
                            {{ $item->category }} · {{ $item->transaction_date?->format('d M Y') ?? '-' }}
                        </small>
                    </div>
                    <span class="finance-petty-amount">− {{ $formatRupiah($item->amount) }}</span>
                </div>
            @empty
                <p class="finance-empty-state">Belum ada pengeluaran operasional.</p>
            @endforelse
        </div>

        <div class="finance-balance-strip">
            <div>
                <span>Saldo kas kecil saat ini</span>
                <strong>{{ $formatRupiah($cashBalance) }}</strong>
            </div>
            <span class="finance-balance-indicator">{{ $cashBalance > 0 ? 'Tersedia' : 'Belum ada saldo' }}</span>
        </div>
        <p class="finance-panel-footnote">Saldo berdasarkan transaksi keuangan terakhir.</p>
    </article>
</section>

{{-- FINANCIAL REPORT SUMMARY --}}
<section class="finance-panel finance-report-panel" id="laporan">
    <div class="finance-panel-heading">
        <div class="finance-panel-title-wrap">
            <span class="finance-panel-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5V4.8A1.8 1.8 0 0 1 5.8 3H20v18H5.8A1.8 1.8 0 0 1 4 19.5Z"/><path d="M8 16v-3m4 3V8m4 8v-5"/></svg>
            </span>
            <div>
                <h2>Ringkasan Laporan Keuangan</h2>
                <p>Perbandingan pemasukan dan pengeluaran {{ $monthLabel }}.</p>
            </div>
        </div>
        <a href="{{ url('/keuangan/laporan') }}" class="finance-text-link">Lihat Laporan <span>→</span></a>
    </div>

    <div class="finance-report-content">
        <div class="finance-report-metrics">
            <div class="finance-report-metric">
                <span class="finance-metric-dot income"></span>
                <small>Total Pemasukan</small>
                <strong>{{ $formatRupiah($monthlyIncome) }}</strong>
            </div>
            <div class="finance-report-metric">
                <span class="finance-metric-dot expense"></span>
                <small>Total Pengeluaran</small>
                <strong>{{ $formatRupiah($monthlyExpense) }}</strong>
            </div>
            <div class="finance-report-metric net">
                <span class="finance-metric-dot net-dot"></span>
                <small>Selisih Pemasukan</small>
                <strong>{{ $formatRupiah($netIncome) }}</strong>
            </div>
        </div>

        <div class="finance-chart" role="img" aria-label="Grafik perbandingan pemasukan dan pengeluaran selama enam bulan">
            <div class="finance-chart-legend">
                <span><i class="income"></i> Pemasukan</span>
                <span><i class="expense"></i> Pengeluaran</span>
            </div>
            <div class="finance-bars">
                @foreach ($chartLabels as $index => $label)
                    @php
                        $incomeHeight = $chartMax > 0
                            ? ($chartIncome[$index] / $chartMax) * 100
                            : 0;
                        $expenseHeight = $chartMax > 0
                            ? ($chartExpense[$index] / $chartMax) * 100
                            : 0;
                    @endphp
                    <div class="finance-bar-group">
                        <div class="finance-bar-pair">
                            <span
                                class="finance-bar income"
                                style="height: {{ $incomeHeight }}%"
                                title="Pemasukan: {{ $formatRupiah($chartIncome[$index]) }}"
                            ></span>
                            <span
                                class="finance-bar expense"
                                style="height: {{ $expenseHeight }}%"
                                title="Pengeluaran: {{ $formatRupiah($chartExpense[$index]) }}"
                            ></span>
                        </div>
                        <small>{{ $label }}</small>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <p class="finance-panel-footnote">Grafik dihitung dari transaksi pemasukan dan pengeluaran di database.</p>
</section>
@endsection
