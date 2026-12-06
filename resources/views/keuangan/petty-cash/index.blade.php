@extends('keuangan.layouts.app')

@section('title', 'Kas Kecil - Lowkey Decoration')

@section('content')
<div class="petty-page">
    <div class="petty-heading">
        <div>
            <span class="petty-eyebrow">KEUANGAN / KAS KECIL</span>
            <h1>Mencatat Kas Kecil</h1>
            <p>Kelola pemasukan dan pengeluaran dana operasional Lowkey Decoration.</p>
        </div>
        <button type="button" class="petty-primary-button" data-open-petty-modal>
            <span aria-hidden="true">＋</span> Catat Transaksi
        </button>
    </div>

    @if (session('success'))
        <div class="petty-alert petty-alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="petty-alert petty-alert-error" role="alert">
            <strong>Periksa kembali input transaksi.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="petty-stats-grid" aria-label="Ringkasan kas kecil">
        <article class="petty-stat-card">
            <span class="petty-stat-icon gold">▣</span>
            <div>
                <span class="petty-stat-label">Saldo Kas Kecil</span>
                <strong>Rp {{ number_format($cashBalance, 0, ',', '.') }}</strong>
                <small>Akumulasi saldo kas kecil</small>
            </div>
        </article>
        <article class="petty-stat-card">
            <span class="petty-stat-icon green">↗</span>
            <div>
                <span class="petty-stat-label">Pemasukan Bulan Ini</span>
                <strong>Rp {{ number_format((float) $monthlyIncome, 0, ',', '.') }}</strong>
                <small>Penambahan dana pada periode terpilih</small>
            </div>
        </article>
        <article class="petty-stat-card">
            <span class="petty-stat-icon orange">↘</span>
            <div>
                <span class="petty-stat-label">Pengeluaran Bulan Ini</span>
                <strong>Rp {{ number_format((float) $monthlyExpense, 0, ',', '.') }}</strong>
                <small>Penggunaan dana pada periode terpilih</small>
            </div>
        </article>
        <article class="petty-stat-card">
            <span class="petty-stat-icon neutral">≡</span>
            <div>
                <span class="petty-stat-label">Jumlah Transaksi</span>
                <strong>{{ number_format($monthlyTransactionCount) }}</strong>
                <small>Transaksi pada periode terpilih</small>
            </div>
        </article>
    </section>

    <section class="petty-panel">
        <div class="petty-panel-heading">
            <div>
                <h2>Riwayat Transaksi Kas Kecil</h2>
                <p>Daftar pemasukan dan pengeluaran dana operasional.</p>
            </div>
            <form method="GET" action="{{ route('keuangan.kas-kecil.index') }}" class="petty-filters">
                <label class="petty-month-filter">
                    <span class="sr-only">Pilih bulan</span>
                    <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()">
                </label>
                <select name="type" aria-label="Filter jenis transaksi" onchange="this.form.submit()">
                    <option value="">Semua transaksi</option>
                    <option value="pemasukan" @selected(request('type') === 'pemasukan')>Pemasukan</option>
                    <option value="pengeluaran" @selected(request('type') === 'pengeluaran')>Pengeluaran</option>
                </select>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari transaksi..." aria-label="Cari transaksi">
                <button type="submit" class="petty-filter-button">Cari</button>
            </form>
        </div>

        <div class="petty-table-wrap">
            <table class="petty-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Kategori</th>
                        <th>Jenis</th>
                        <th>Nominal</th>
                        <th>Saldo Setelah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td>{{ $transaction->transaction_date?->format('d M Y') ?? '-' }}</td>
                            <td class="petty-description-cell">
                                <strong>{{ $transaction->description ?: $transaction->category }}</strong>
                                @if ($transaction->description && $transaction->description !== $transaction->category)
                                    <small>{{ $transaction->category }}</small>
                                @endif
                            </td>
                            <td>{{ $transaction->category }}</td>
                            <td>
                                <span class="petty-type-badge {{ $transaction->type === 'pemasukan' ? 'income' : 'expense' }}">
                                    {{ ucfirst($transaction->type) }}
                                </span>
                            </td>
                            <td class="{{ $transaction->type === 'pemasukan' ? 'petty-money-income' : 'petty-money-expense' }}">
                                {{ $transaction->type === 'pemasukan' ? '+' : '−' }} Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}
                            </td>
                            <td>Rp {{ number_format((float) $transaction->balance_after, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="petty-empty-state">
                                <span>Belum ada transaksi kas kecil pada periode ini.</span>
                                <button type="button" data-open-petty-modal>Catat transaksi pertama</button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="petty-table-footer">
            <span>Menampilkan {{ $transactions->firstItem() ?? 0 }}–{{ $transactions->lastItem() ?? 0 }} dari {{ $transactions->total() }} transaksi</span>
            {{ $transactions->links() }}
        </div>
    </section>
</div>

{{-- MODAL CATAT TRANSAKSI --}}
<div class="petty-modal-backdrop {{ $errors->any() ? 'is-open' : '' }}" id="pettyTransactionModal" aria-hidden="{{ $errors->any() ? 'false' : 'true' }}">
    <section class="petty-modal" role="dialog" aria-modal="true" aria-labelledby="pettyModalTitle">
        <div class="petty-modal-heading">
            <div>
                <span class="petty-eyebrow">KAS KECIL</span>
                <h2 id="pettyModalTitle">Catat Transaksi Baru</h2>
                <p>Masukkan detail pemasukan atau pengeluaran kas.</p>
            </div>
            <button type="button" class="petty-modal-close" data-close-petty-modal aria-label="Tutup">×</button>
        </div>

        <form action="{{ route('keuangan.kas-kecil.store') }}" method="POST" class="petty-form">
            @csrf
            <div class="petty-form-field">
                <label for="pettyType">Jenis Transaksi <span>*</span></label>
                <select name="type" id="pettyType" required>
                    <option value="pengeluaran" @selected(old('type', 'pengeluaran') === 'pengeluaran')>Pengeluaran</option>
                    <option value="pemasukan" @selected(old('type') === 'pemasukan')>Pemasukan / Penambahan Saldo</option>
                </select>
                @error('type') <small class="petty-field-error">{{ $message }}</small> @enderror
            </div>

            <div class="petty-form-field">
                <label for="pettyCategory">Kategori <span>*</span></label>
                <select name="category" id="pettyCategory" required>
                    <option value="">Pilih kategori</option>
                    <option value="Transportasi" @selected(old('category') === 'Transportasi')>Transportasi</option>
                    <option value="Perlengkapan" @selected(old('category') === 'Perlengkapan')>Perlengkapan</option>
                    <option value="Konsumsi" @selected(old('category') === 'Konsumsi')>Konsumsi</option>
                    <option value="Operasional" @selected(old('category') === 'Operasional')>Operasional</option>
                    <option value="Administrasi" @selected(old('category') === 'Administrasi')>Administrasi</option>
                    <option value="Penambahan Saldo" @selected(old('category') === 'Penambahan Saldo')>Penambahan Saldo</option>
                    <option value="Lainnya" @selected(old('category') === 'Lainnya')>Lainnya</option>
                </select>
                @error('category') <small class="petty-field-error">{{ $message }}</small> @enderror
            </div>

            <div class="petty-form-grid">
                <div class="petty-form-field">
                    <label for="pettyAmount">Nominal (Rp) <span>*</span></label>
                    <input type="number" name="amount" id="pettyAmount" min="0.01" max="9999999999.99" step="0.01" value="{{ old('amount') }}" placeholder="Contoh: 150000" required>
                    @error('amount') <small class="petty-field-error">{{ $message }}</small> @enderror
                </div>
                <div class="petty-form-field">
                    <label for="pettyDate">Tanggal Transaksi <span>*</span></label>
                    <input type="date" name="transaction_date" id="pettyDate" value="{{ old('transaction_date', now()->toDateString()) }}" required>
                    @error('transaction_date') <small class="petty-field-error">{{ $message }}</small> @enderror
                </div>
            </div>

            <div class="petty-form-field">
                <label for="pettyDescription">Keterangan</label>
                <textarea name="description" id="pettyDescription" rows="3" maxlength="2000" placeholder="Tuliskan detail transaksi (opsional)">{{ old('description') }}</textarea>
                @error('description') <small class="petty-field-error">{{ $message }}</small> @enderror
            </div>

            <div class="petty-modal-actions">
                <button type="button" class="petty-secondary-button" data-close-petty-modal>Batal</button>
                <button type="submit" class="petty-primary-button">Simpan Transaksi</button>
            </div>
        </form>
    </section>
</div>
@endsection

