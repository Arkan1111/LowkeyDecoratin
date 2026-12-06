
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - LowkeyDecoratin</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f5f7fb;
            color: #253247;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #172538;
            color: white;
            position: fixed;
            padding: 30px 20px;
        }

        .brand {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #aab5c3;
            font-size: 12px;
            margin-bottom: 40px;
        }

        .menu a {
            display: block;
            text-decoration: none;
            color: #cbd5e1;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .menu a:hover,
        .menu a.active {
            background: #239b73;
            color: white;
        }

        .logout {
            margin-top: 30px;
        }

        .logout button {
            width: 100%;
            padding: 13px;
            background: #df6868;
            border: none;
            color: white;
            border-radius: 8px;
            cursor: pointer;
        }

        .main {
            margin-left: 250px;
            padding: 35px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 27px;
        }

        .header p {
            color: #8994a5;
            margin-top: 8px;
        }

        .card-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .card p {
            color: #8994a5;
            margin-bottom: 15px;
        }

        .card h2 {
            font-size: 24px;
        }

        .income {
            color: #239b73;
        }

        .expense {
            color: #df6868;
        }

        .balance {
            color: #5287d5;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .panel h2 {
            margin-bottom: 20px;
            font-size: 19px;
        }

        .filter {
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .field label {
            font-size: 13px;
            color: #64748b;
        }

        input {
            padding: 11px;
            border: 1px solid #dce2eb;
            border-radius: 7px;
        }

        .btn {
            padding: 12px 18px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            color: white;
            background: #239b73;
        }

        .btn-reset {
            background: #64748b;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 7px;
            color: white;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #edf0f5;
            font-size: 14px;
        }

        th {
            background: #f8fafc;
            color: #64748b;
        }

        .badge {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .badge-income {
            color: #16865e;
            background: #e4f6ed;
        }

        .badge-expense {
            color: #d34c4c;
            background: #fdeaea;
        }

        .pagination {
            margin-top: 20px;
        }

        .pagination nav {
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }

        .pagination a,
        .pagination span {
            color: #239b73;
            text-decoration: none;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #8994a5;
        }

        .error {
            color: #df6868;
            font-size: 13px;
        }

        @media (max-width: 850px) {
            .sidebar {
                width: 190px;
            }

            .main {
                margin-left: 190px;
                padding: 20px;
            }

            .card-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 18px;
            }

            .header {
                align-items: flex-start;
            }

            .filter {
                flex-direction: column;
                align-items: stretch;
            }

            .field input,
            .filter button {
                width: 100%;
            }
        }

        @media print {
            .sidebar,
            .filter,
            .no-print {
                display: none !important;
            }

            .main {
                margin: 0;
                padding: 0;
            }

            body {
                background: white;
            }

            .panel,
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">LOWKEY DECORATIN</div>
    <div class="subtitle">FINANCE MANAGEMENT</div>

    <nav class="menu">
        <a href="{{ route('keuangan.dashboard') }}">Dashboard</a>
        <a href="{{ route('keuangan.dashboard') }}">Pemasukan</a>
        <a href="{{ route('keuangan.dashboard') }}">Pengeluaran</a>
        <a href="{{ route('keuangan.dashboard') }}">Riwayat Transaksi</a>
        <a href="{{ route('keuangan.laporan') }}" class="active">Laporan Keuangan</a>
    </nav>

    <form action="{{ route('logout') }}" method="POST" class="logout">
        @csrf
        <button type="submit">Logout</button>
    </form>
</aside>

<main class="main">

    <div class="header">
        <div>
            <h1>Laporan Keuangan</h1>
            <p>Ringkasan pemasukan dan pengeluaran LowkeyDecoratin</p>
        </div>

        <button class="btn no-print" onclick="window.print()">
            Cetak Laporan
        </button>
    </div>

    <section class="card-container">
        <div class="card">
            <p>Total Pemasukan</p>
            <h2 class="income">
                Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
            </h2>
        </div>

        <div class="card">
            <p>Total Pengeluaran</p>
            <h2 class="expense">
                Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
            </h2>
        </div>

        <div class="card">
            <p>Total Saldo</p>
            <h2 class="balance">
                Rp {{ number_format($totalSaldo, 0, ',', '.') }}
            </h2>
        </div>
    </section>

    <section class="panel no-print">
        <h2>Filter Periode Laporan</h2>

        <form action="{{ route('keuangan.laporan') }}" method="GET" class="filter">
            <div class="field">
                <label>Tanggal Mulai</label>
                <input
                    type="date"
                    name="start_date"
                    value="{{ request('start_date') }}"
                >
                @error('start_date')
                    <span class="error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label>Tanggal Akhir</label>
                <input
                    type="date"
                    name="end_date"
                    value="{{ request('end_date') }}"
                >
                @error('end_date')
                    <span class="error">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="btn">Tampilkan</button>

            <a href="{{ route('keuangan.laporan') }}" class="btn-reset">
                Reset
            </a>
        </form>
    </section>

    <section class="panel">
        <h2>Detail Transaksi</h2>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Transaksi</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td>
                                {{ $transactions->firstItem() + $loop->index }}
                            </td>

                            <td>{{ $transaction->transaction_code }}</td>

                            <td>
                                {{ $transaction->transaction_date->format('d-m-Y') }}
                            </td>

                            <td>{{ $transaction->description }}</td>

                            <td>
                                @if ($transaction->type === 'pemasukan')
                                    <span class="badge badge-income">
                                        Pemasukan
                                    </span>
                                @else
                                    <span class="badge badge-expense">
                                        Pengeluaran
                                    </span>
                                @endif
                            </td>

                            <td>
                                Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada transaksi pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination no-print">
            {{ $transactions->links() }}
        </div>
    </section>

</main>

</body>
</html>