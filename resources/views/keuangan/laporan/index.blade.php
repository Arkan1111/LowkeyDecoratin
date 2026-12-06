@extends('keuangan.layouts.app')

@section('title', 'Laporan Keuangan - Lowkey Decoration')

@section('content')
<div class="report-page">
    <div class="report-heading">
        <div>
            <span class="report-eyebrow">KEUANGAN / LAPORAN</span>
            <h1>Laporan Keuangan</h1>
            <p>Pantau pemasukan, pengeluaran, dan transaksi keuangan Lowkey Decoration.</p>
        </div>
        <a class="report-export-button" href="{{ route('keuangan.laporan.export', request()->query()) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M4 17v3h16v-3"/></svg>
            Export Excel
        </a>
    </div>

    <section class="report-filter-panel">
        <form method="GET" action="{{ route('keuangan.laporan.index') }}" class="report-filter-form">
            <div class="report-filter-field">
                <label for="start_date">Dari tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] }}" required>
            </div>
            <div class="report-filter-field">
                <label for="end_date">Sampai tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] }}" min="{{ $filters['start_date'] }}" required>
            </div>
            <div class="report-filter-field">
                <label for="type">Jenis transaksi</label>
                <select id="type" name="type">
                    <option value="">Semua transaksi</option>
                    <option value="pemasukan" @selected($filters['type'] === 'pemasukan')>Pemasukan</option>
                    <option value="pengeluaran" @selected($filters['type'] === 'pengeluaran')>Pengeluaran</option>
                </select>
            </div>
            <div class="report-filter-field report-search-field">
                <label for="search">Cari transaksi</label>
                <input type="search" id="search" name="search" value="{{ $filters['search'] }}" placeholder="Kategori, keterangan, pelanggan...">
            </div>
            <div class="report-filter-actions">
                <button type="submit" class="report-filter-button">Terapkan</button>
                <a href="{{ route('keuangan.laporan.index') }}" class="report-reset-button">Reset</a>
            </div>
        </form>
    </section>

    <section class="report-summary-grid" aria-label="Ringkasan laporan">
        <article class="report-summary-card income-card">
            <span class="report-card-icon">↗</span>
            <div>
                <span>Total Pemasukan</span>
                <strong>Rp {{ number_format((float) $totalIncome, 0, ',', '.') }}</strong>
                <small>Transaksi pemasukan pada periode terpilih</small>
            </div>
        </article>
        <article class="report-summary-card expense-card">
            <span class="report-card-icon">↘</span>
            <div>
                <span>Total Pengeluaran</span>
                <strong>Rp {{ number_format((float) $totalExpense, 0, ',', '.') }}</strong>
                <small>Transaksi pengeluaran pada periode terpilih</small>
            </div>
        </article>
        <article class="report-summary-card net-card">
            <span class="report-card-icon">＝</span>
            <div>
                <span>Selisih Pemasukan</span>
                <strong>Rp {{ number_format((float) $netAmount, 0, ',', '.') }}</strong>
                <small>Pemasukan dikurangi pengeluaran</small>
            </div>
        </article>
        <article class="report-summary-card count-card">
            <span class="report-card-icon">#</span>
            <div>
                <span>Jumlah Transaksi</span>
                <strong>{{ number_format($totalTransactions, 0, ',', '.') }}</strong>
                <small>Seluruh transaksi dalam periode terpilih</small>
            </div>
        </article>
    </section>

    <section class="report-chart-panel">
        <div class="report-section-heading">
            <div>
                <span class="report-eyebrow">ANALISIS KEUANGAN</span>
                <h2>Perbandingan Pemasukan & Pengeluaran</h2>
                <p>Ringkasan transaksi per bulan pada periode yang dipilih.</p>
            </div>
            <div class="report-chart-legend">
                <span><i class="legend-income"></i> Pemasukan</span>
                <span><i class="legend-expense"></i> Pengeluaran</span>
            </div>
        </div>

        @if ($chartData->isNotEmpty())
            <div class="report-chart-scroll">
                <div class="report-chart-gridlines">
                    <span></span><span></span><span></span><span></span>
                </div>
                <div class="report-chart-bars">
                    @foreach ($chartData as $month)
                        @php
                            $incomeHeight = $chartMax > 0 ? ($month['income'] / $chartMax) * 100 : 0;
                            $expenseHeight = $chartMax > 0 ? ($month['expense'] / $chartMax) * 100 : 0;
                        @endphp
                        <div class="report-chart-month">
                            <div class="report-chart-pair">
                                <span class="report-chart-bar bar-income"
                                    style="height: {{ max($month['income'] > 0 ? 3 : 0, $incomeHeight) }}%"
                                    title="Pemasukan: Rp {{ number_format($month['income'], 0, ',', '.') }}"></span>
                                <span class="report-chart-bar bar-expense"
                                    style="height: {{ max($month['expense'] > 0 ? 3 : 0, $expenseHeight) }}%"
                                    title="Pengeluaran: Rp {{ number_format($month['expense'], 0, ',', '.') }}"></span>
                            </div>
                            <small>{{ $month['label'] }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="report-empty-chart">Belum ada transaksi pada periode ini.</div>
        @endif
    </section>

    <section class="report-table-panel">
        <div class="report-section-heading report-table-heading">
            <div>
                <span class="report-eyebrow">RIWAYAT TRANSAKSI</span>
                <h2>Detail Transaksi Keuangan</h2>
                <p>{{ $transactions->total() }} transaksi ditemukan berdasarkan filter.</p>
            </div>
            <a class="report-export-link" href="{{ route('keuangan.laporan.export', request()->query()) }}">
                Export Excel <span>↓</span>
            </a>
        </div>

        <div class="report-table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th>Referensi</th>
                        <th>Nominal</th>
                        <th>Dicatat Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        @php
                            $reference = $transaction->payment?->reservation?->reservation_code
                                ?? ($transaction->payment ? 'PAY-' . $transaction->payment->id : '-');
                        @endphp
                        <tr>
                            <td>{{ $transaction->transaction_date?->format('d M Y') ?? '-' }}</td>
                            <td>
                                <span class="report-type-badge {{ $transaction->type === 'pemasukan' ? 'type-income' : 'type-expense' }}">
                                    {{ ucfirst($transaction->type) }}
                                </span>
                            </td>
                            <td>{{ $transaction->category }}</td>
                            <td class="report-description">{{ $transaction->description ?: '-' }}</td>
                            <td>{{ $reference }}</td>
                            <td class="report-number {{ $transaction->type === 'pemasukan' ? 'text-income' : 'text-expense' }}">
                                {{ $transaction->type === 'pemasukan' ? '+' : '−' }} Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}
                            </td>
                            <td>{{ $transaction->creator?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="report-empty-row">Tidak ada transaksi untuk filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="report-pagination">
            {{ $transactions->links() }}
        </div>
        <p class="report-footnote">Laporan dihitung berdasarkan catatan pada tabel financial_transactions.</p>
    </section>
</div>
@endsection
