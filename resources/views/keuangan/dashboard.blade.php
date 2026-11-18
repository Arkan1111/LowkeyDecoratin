
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance Dashboard - LowkeyDecoratin</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * { box-sizing: border-box; }

        :root {
            --navy: #172538;
            --navy-light: #23364e;
            --green: #239b73;
            --red: #df6868;
            --blue: #5287d5;
            --text: #253247;
            --muted: #8994a5;
            --bg: #f5f7fb;
            --border: #edf0f5;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 250px;
            padding: 30px 20px;
            background: var(--navy);
            color: white;
            display: flex;
            flex-direction: column;
            z-index: 10;
        }

        .brand {
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .subtitle {
            font-size: 10px;
            letter-spacing: 2px;
            color: #aab8ca;
            margin-top: 8px;
            margin-bottom: 42px;
        }

        .menu-title {
            color: #8797ab;
            font-size: 10px;
            letter-spacing: 1.5px;
            margin: 0 0 13px 10px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px;
            color: #c5cfdd;
            text-decoration: none;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 7px;
            transition: .2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: var(--navy-light);
            color: white;
        }

        .sidebar a.active {
            border-left: 3px solid #52c99c;
        }

        .logout {
            margin-top: auto;
        }

        .logout button {
            width: 100%;
            padding: 13px;
            border: 1px solid #40516a;
            background: transparent;
            color: white;
            border-radius: 9px;
            cursor: pointer;
        }

        .logout button:hover { background: #354761; }

        .main {
            margin-left: 250px;
            padding: 35px 40px;
            max-width: 1600px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }

        .topbar h1 {
            margin: 0 0 8px;
            font-size: 26px;
        }

        .topbar p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 12px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 10px 15px;
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #e1f4ec;
            color: #239b73;
            display: grid;
            place-items: center;
            font-weight: bold;
        }

        .profile strong { font-size: 12px; }
        .profile small {
            display: block;
            color: var(--muted);
            margin-top: 4px;
            font-size: 11px;
        }

        .section-heading {
            margin: 0 0 16px;
            font-size: 16px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat {
            background: white;
            padding: 21px;
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(25, 40, 65, .035);
        }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 19px;
        }

        .stat-label {
            color: var(--muted);
            font-size: 12px;
        }

        .stat-icon {
            width: 39px;
            height: 39px;
            display: grid;
            place-items: center;
            border-radius: 11px;
            font-size: 19px;
        }

        .icon-green { background: #e4f6ee; }
        .icon-red { background: #fff0ef; }
        .icon-blue { background: #eaf1ff; }
        .icon-brown { background: #f6efe5; }

        .stat h2 {
            margin: 0;
            font-size: 21px;
            overflow-wrap: anywhere;
        }

        .green { color: var(--green); }
        .red { color: var(--red); }
        .blue { color: var(--blue); }
        .brown { color: #a17a48; }

        .card {
            background: white;
            padding: 24px;
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(25, 40, 65, .035);
            min-width: 0;
        }

        .card-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }

        .card-heading h3 {
            margin: 0;
            font-size: 15px;
        }

        .card-heading span {
            color: var(--muted);
            font-size: 11px;
        }

        .chart-card { margin-bottom: 24px; }
        .chart-wrap { height: 290px; position: relative; }

        .forms-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }

        label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #e1e6ed;
            border-radius: 8px;
            margin-bottom: 17px;
            font: inherit;
            font-size: 13px;
            outline: none;
        }

        input:focus {
            border-color: #6d9bd9;
            box-shadow: 0 0 0 3px #5287d51a;
        }

        button {
            border: 0;
            padding: 12px 17px;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }

        .income-btn { background: var(--green); }
        .expense-btn { background: var(--red); }

        .alert {
            padding: 14px 17px;
            background: #e6f6ed;
            color: #23774f;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .errors {
            background: #fff0ef;
            color: #ad4141;
        }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 680px;
        }

        th, td {
            text-align: left;
            padding: 15px 12px;
            border-bottom: 1px solid var(--border);
            font-size: 12px;
        }

        th {
            color: var(--muted);
            font-weight: 600;
            background: #fafbfd;
        }

        td { color: #526075; }

        .code {
            font-weight: 700;
            color: #405675;
        }

        .type {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .type-income {
            color: #23845e;
            background: #e4f6ee;
        }

        .type-expense {
            color: #c65353;
            background: #fff0ef;
        }

        .delete {
            padding: 8px 11px;
            background: #fff0ef;
            color: #cf5656;
            font-size: 11px;
        }

        .delete:hover { background: #ffe1df; }

        .pagination { margin-top: 20px; }

        .pagination nav p {
            color: var(--muted);
            font-size: 12px;
        }

        .pagination nav div {
            display: flex;
            gap: 5px;
            align-items: center;
        }

        .pagination a,
        .pagination span[aria-current="page"] span,
        .pagination span[aria-disabled="true"] span {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 7px;
            background: white;
            border: 1px solid var(--border);
            color: var(--text);
            text-decoration: none;
            font-size: 12px;
        }

        .pagination span[aria-current="page"] span {
            background: var(--navy);
            color: white;
        }

        @media(max-width: 1150px) {
            .stats { grid-template-columns: repeat(2, 1fr); }
            .main { padding: 28px; }
        }

        @media(max-width: 750px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .subtitle { margin-bottom: 20px; }
            .logout { margin-top: 18px; }
            .main { margin-left: 0; padding: 22px 16px; }
            .topbar { align-items: flex-start; flex-direction: column; }
            .forms-grid { grid-template-columns: 1fr; }
        }

        @media(max-width: 450px) {
            .stats { grid-template-columns: 1fr; }
            .stat h2 { font-size: 19px; }
        }
    </style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">LOWKEY DECORATIN</div>
    <div class="subtitle">FINANCE MANAGEMENT</div>

    <div class="menu-title">MENU UTAMA</div>

    <a href="{{ route('keuangan.dashboard') }}" class="active">
        <span>▦</span> Dashboard
    </a>
    <a href="#pemasukan">
        <span>↗</span> Pemasukan
    </a>
    <a href="#pengeluaran">
        <span>↙</span> Pengeluaran
    </a>
    <a href="#riwayat">
        <span>▤</span> Riwayat Transaksi
    </a>

    <form action="{{ route('logout') }}" method="POST" class="logout">
        @csrf
        <button type="submit">↪ &nbsp; Logout</button>
    </form>
</aside>

<main class="main">

    <header class="topbar">
        <div>
            <h1>Dashboard Keuangan</h1>
            <p>Selamat datang! Berikut ringkasan keuangan LowkeyDecoratin.</p>
        </div>

        <div class="profile">
            <div class="avatar">K</div>
            <div>
                <strong>{{ auth()->user()->name }}</strong>
                <small>Tim Keuangan</small>
            </div>
        </div>
    </header>

    @if(session('success'))
        <div class="alert">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert errors">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <h2 class="section-heading">Ringkasan Keuangan</h2>

    <section class="stats">
        <div class="stat">
            <div class="stat-top">
                <span class="stat-label">Total Pemasukan</span>
                <span class="stat-icon icon-green">↗</span>
            </div>
            <h2 class="green">Rp{{ number_format($totalPemasukan, 0, ',', '.') }}</h2>
        </div>

        <div class="stat">
            <div class="stat-top">
                <span class="stat-label">Total Pengeluaran</span>
                <span class="stat-icon icon-red">↙</span>
            </div>
            <h2 class="red">Rp{{ number_format($totalPengeluaran, 0, ',', '.') }}</h2>
        </div>

        <div class="stat">
            <div class="stat-top">
                <span class="stat-label">Total Saldo</span>
                <span class="stat-icon icon-blue">Rp</span>
            </div>
            <h2 class="blue">Rp{{ number_format($totalSaldo, 0, ',', '.') }}</h2>
        </div>

        <div class="stat">
            <div class="stat-top">
                <span class="stat-label">Total Transaksi</span>
                <span class="stat-icon icon-brown">▤</span>
            </div>
            <h2 class="brown">{{ number_format($totalTransaksi, 0, ',', '.') }}</h2>
        </div>
    </section>

    <section class="card chart-card">
        <div class="card-heading">
            <h3>Grafik Keuangan</h3>
            <span>6 bulan terakhir</span>
        </div>
        <div class="chart-wrap">
            <canvas id="financeChart"></canvas>
        </div>
    </section>

    <section class="forms-grid">

        <div class="card" id="pemasukan">
            <div class="card-heading">
                <h3>Tambah Pemasukan</h3>
                <span class="green">+ Pemasukan</span>
            </div>

            <form action="{{ route('keuangan.transactions.store') }}" method="POST">
                @csrf
                <input type="hidden" name="type" value="pemasukan">

                <label>Keterangan</label>
                <input type="text" name="description"
                       placeholder="Contoh: Penjualan dekorasi" required>

                <label>Jumlah (Rp)</label>
                <input type="number" name="amount" min="1"
                       placeholder="Masukkan jumlah pemasukan" required>

                <label>Tanggal Transaksi</label>
                <input type="date" name="transaction_date"
                       value="{{ date('Y-m-d') }}" required>

                <button type="submit" class="income-btn">
                    Simpan Pemasukan
                </button>
            </form>
        </div>

        <div class="card" id="pengeluaran">
            <div class="card-heading">
                <h3>Tambah Pengeluaran</h3>
                <span class="red">− Pengeluaran</span>
            </div>

            <form action="{{ route('keuangan.transactions.store') }}" method="POST">
                @csrf
                <input type="hidden" name="type" value="pengeluaran">

                <label>Keterangan</label>
                <input type="text" name="description"
                       placeholder="Contoh: Pembelian bahan dekorasi" required>

                <label>Jumlah (Rp)</label>
                <input type="number" name="amount" min="1"
                       placeholder="Masukkan jumlah pengeluaran" required>

                <label>Tanggal Transaksi</label>
                <input type="date" name="transaction_date"
                       value="{{ date('Y-m-d') }}" required>

                <button type="submit" class="expense-btn">
                    Simpan Pengeluaran
                </button>
            </form>
        </div>

    </section>

    <section class="card" id="riwayat">
        <div class="card-heading">
            <h3>Riwayat Transaksi</h3>
            <span>Daftar seluruh transaksi</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode Transaksi</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td class="code">{{ $transaction->transaction_code }}</td>
                            <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                            <td>{{ $transaction->description }}</td>
                            <td>
                                @if($transaction->type == 'pemasukan')
                                    <span class="type type-income">Pemasukan</span>
                                @else
                                    <span class="type type-expense">Pengeluaran</span>
                                @endif
                            </td>
                            <td>
                                <strong>
                                    Rp{{ number_format($transaction->amount, 0, ',', '.') }}
                                </strong>
                            </td>
                            <td>
                                <form action="{{ route('keuangan.transactions.destroy', $transaction) }}"
                                      method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="delete">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:30px;color:#8994a5">
                                Belum ada transaksi keuangan.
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

<script>
    const labels = @json($bulan);
    const pemasukan = @json($dataPemasukan);
    const pengeluaran = @json($dataPengeluaran);

    new Chart(document.getElementById('financeChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: pemasukan,
                    backgroundColor: '#239b73',
                    borderRadius: 6,
                    barPercentage: 0.65
                },
                {
                    label: 'Pengeluaran',
                    data: pengeluaran,
                    backgroundColor: '#df6868',
                    borderRadius: 6,
                    barPercentage: 0.65
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'top',
                    labels: { usePointStyle: true, boxWidth: 8 }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': Rp' +
                                new Intl.NumberFormat('id-ID').format(context.raw);
                        }
                    }
                }
            },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f0f2f6' },
                    ticks: {
                        callback: function(value) {
                            return 'Rp' + new Intl.NumberFormat('id-ID').format(value);
                        }
                    }
                }
            }
        }
    });
</script>

</body>
</html>
