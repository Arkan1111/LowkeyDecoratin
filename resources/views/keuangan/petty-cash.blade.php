<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petty Cash - LowkeyDecoratin</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f7fb;
            color: #253247;
        }

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 250px;
            padding: 30px 20px;
            background: #172538;
            color: white;
        }

        .brand { font-size: 20px; font-weight: bold; }
        .subtitle {
            color: #aab8ca;
            font-size: 11px;
            margin: 8px 0 40px;
        }

        .sidebar a {
            display: block;
            padding: 13px;
            margin-bottom: 8px;
            color: #c5cfdd;
            text-decoration: none;
            border-radius: 8px;
        }

        .sidebar a:hover, .sidebar a.active {
            background: #23364e;
            color: white;
        }

        .main {
            margin-left: 250px;
            padding: 35px;
            max-width: 1600px;
        }

        h1 { margin: 0 0 8px; }
        .muted { color: #8994a5; font-size: 13px; }

        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin: 25px 0;
        }

        .card, .panel {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(20, 35, 55, .04);
        }

        .card small { color: #8994a5; }
        .card h2 { margin: 12px 0 0; font-size: 23px; }
        .green { color: #239b73; }
        .red { color: #df6868; }

        .panel { margin-bottom: 22px; }
        .panel h3 { margin: 0 0 18px; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 7px;
        }

        input, select {
            width: 100%;
            padding: 11px;
            border: 1px solid #dce2eb;
            border-radius: 7px;
            background: white;
        }

        button, .btn {
            border: 0;
            padding: 11px 16px;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 13px;
        }

        .primary { background: #239b73; color: white; }
        .edit { background: #5287d5; color: white; }
        .delete { background: #df6868; color: white; }
        .secondary { background: #edf0f5; color: #253247; }

        .form-actions { margin-top: 15px; }

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: end;
        }

        .filters > div { min-width: 150px; }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        th, td {
            padding: 13px 10px;
            border-bottom: 1px solid #edf0f5;
            text-align: left;
            vertical-align: middle;
        }

        th { color: #8994a5; font-weight: 600; }

        .pill {
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            background: #e8f7f0;
            color: #239b73;
        }

        .pill.out {
            background: #fff0f0;
            color: #df6868;
        }

        .alert {
            padding: 13px;
            border-radius: 8px;
            background: #e8f7f0;
            color: #18734f;
            margin: 15px 0;
        }

        .inline-form {
            display: inline;
        }

        .edit-form {
            min-width: 190px;
            display: grid;
            gap: 6px;
        }

        .edit-form input, .edit-form select {
            padding: 7px;
            font-size: 12px;
        }

        .pagination { margin-top: 18px; }

        @media(max-width: 900px) {
            .sidebar {
                position: static;
                width: 100%;
                padding: 18px;
            }

            .subtitle { margin-bottom: 15px; }
            .main { margin-left: 0; padding: 20px; }
            .cards { grid-template-columns: 1fr; }
        }

        @media(max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="brand">LOWKEY DECORATIN</div>
    <div class="subtitle">FINANCE MANAGEMENT</div>

    <a href="{{ route('keuangan.dashboard') }}">Dashboard</a>
    <a href="{{ route('keuangan.laporan') }}">Laporan Keuangan</a>
    <a href="{{ route('keuangan.pembayaran') }}">Pembayaran</a>
    <a href="{{ route('keuangan.petty-cash') }}" class="active">Petty Cash</a>

    <form action="{{ route('logout') }}" method="POST" style="margin-top:30px">
        @csrf
        <button class="delete" style="width:100%">Logout</button>
    </form>
</aside>

<main class="main">
    <h1>Petty Cash</h1>
    <p class="muted">Pengelolaan pemasukan dan pengeluaran kas kecil.</p>

    @if(session('success'))
        <div class="alert">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert" style="background:#fff0f0;color:#a52b2b">
            <ul style="margin:0;padding-left:20px">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="cards">
        <div class="card">
            <small>Total Pemasukan</small>
            <h2 class="green">
                Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
            </h2>
        </div>

        <div class="card">
            <small>Total Pengeluaran</small>
            <h2 class="red">
                Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
            </h2>
        </div>

        <div class="card">
            <small>Saldo Kas Kecil</small>
            <h2>
                Rp {{ number_format($saldo, 0, ',', '.') }}
            </h2>
        </div>
    </section>

    <section class="panel">
        <h3>Tambah Transaksi Kas Kecil</h3>

        <form action="{{ route('keuangan.petty-cash.store') }}" method="POST">
            @csrf

            <div class="form-grid">
                <div>
                    <label>Jenis Transaksi</label>
                    <select name="type" required>
                        <option value="">Pilih jenis</option>
                        <option value="pemasukan">Pemasukan</option>
                        <option value="pengeluaran">Pengeluaran</option>
                    </select>
                </div>

                <div>
                    <label>Kategori</label>
                    <select name="category" required>
                        <option value="">Pilih kategori</option>
                        <option value="Operasional">Operasional</option>
                        <option value="Perlengkapan">Perlengkapan</option>
                        <option value="Transportasi">Transportasi</option>
                        <option value="Konsumsi">Konsumsi</option>
                        <option value="Pemeliharaan">Pemeliharaan</option>
                        <option value="Penambahan Kas">Penambahan Kas</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div>
                    <label>Keterangan</label>
                    <input
                        type="text"
                        name="description"
                        value="{{ old('description') }}"
                        placeholder="Contoh: Pembelian alat tulis"
                        maxlength="255"
                        required
                    >
                </div>

                <div>
                    <label>Jumlah (Rp)</label>
                    <input
                        type="number"
                        name="amount"
                        min="1"
                        step="0.01"
                        value="{{ old('amount') }}"
                        placeholder="Masukkan jumlah"
                        required
                    >
                </div>

                <div>
                    <label>Tanggal Transaksi</label>
                    <input
                        type="date"
                        name="transaction_date"
                        value="{{ old('transaction_date', date('Y-m-d')) }}"
                        required
                    >
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="primary">Simpan Transaksi</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <h3>Filter Transaksi</h3>

        <form method="GET" action="{{ route('keuangan.petty-cash') }}" class="filters">
            <div>
                <label>Jenis</label>
                <select name="type">
                    <option value="">Semua jenis</option>
                    <option value="pemasukan" @selected(request('type') === 'pemasukan')>
                        Pemasukan
                    </option>
                    <option value="pengeluaran" @selected(request('type') === 'pengeluaran')>
                        Pengeluaran
                    </option>
                </select>
            </div>

            <div>
                <label>Dari tanggal</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}">
            </div>

            <div>
                <label>Sampai tanggal</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}">
            </div>

            <button class="primary" type="submit">Terapkan</button>
            <a class="btn secondary" href="{{ route('keuangan.petty-cash') }}">Reset</a>
        </form>
    </section>

    <section class="panel">
        <h3>Riwayat Transaksi Kas Kecil</h3>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th>Jumlah</th>
                        <th>Edit</th>
                        <th>Hapus</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($transactions as $item)
                        <tr>
                            <td>{{ $item->transaction_code }}</td>
                            <td>{{ $item->transaction_date->format('d/m/Y') }}</td>
                            <td>
                                <span class="pill {{ $item->type === 'pengeluaran' ? 'out' : '' }}">
                                    {{ ucfirst($item->type) }}
                                </span>
                            </td>
                            <td>{{ $item->category }}</td>
                            <td>{{ $item->description }}</td>
                            <td>
                                Rp {{ number_format($item->amount, 0, ',', '.') }}
                            </td>
                            <td>
                                <details>
                                    <summary class="btn edit">Edit</summary>

                                    <form
                                        class="edit-form"
                                        action="{{ route('keuangan.petty-cash.update', $item) }}"
                                        method="POST"
                                    >
                                        @csrf
                                        @method('PUT')

                                        <select name="type" required>
                                            <option value="pemasukan" @selected($item->type === 'pemasukan')>
                                                Pemasukan
                                            </option>
                                            <option value="pengeluaran" @selected($item->type === 'pengeluaran')>
                                                Pengeluaran
                                            </option>
                                        </select>

                                        <input
                                            name="category"
                                            value="{{ $item->category }}"
                                            maxlength="100"
                                            required
                                        >

                                        <input
                                            name="description"
                                            value="{{ $item->description }}"
                                            maxlength="255"
                                            required
                                        >

                                        <input
                                            type="number"
                                            name="amount"
                                            value="{{ $item->amount }}"
                                            min="1"
                                            step="0.01"
                                            required
                                        >

                                        <input
                                            type="date"
                                            name="transaction_date"
                                            value="{{ $item->transaction_date->format('Y-m-d') }}"
                                            required
                                        >

                                        <button class="primary" type="submit">Simpan Edit</button>
                                    </form>
                                </details>
                            </td>
                            <td>
                                <form
                                    class="inline-form"
                                    action="{{ route('keuangan.petty-cash.destroy', $item) }}"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button class="delete" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:25px">
                                Belum ada transaksi kas kecil.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $transactions->links() }}
        </div>
    </section>
</main>

</body>
</html>