<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan Saya - LowkeyDecoratin</title>
    <style>
        * { box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background: #f7f4f0;
            color: #342c27;
            margin: 0;
            padding: 25px 6%;
        }

        h1 { color: #594333; }

        .order {
            background: white;
            padding: 22px;
            margin: 18px 0;
            border-radius: 12px;
            box-shadow: 0 2px 8px #0000000d;
        }

        .status {
            display: inline-block;
            background: #f1e3d5;
            padding: 7px 12px;
            border-radius: 20px;
            color: #79583f;
        }

        .message {
            padding: 13px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .success { background: #d9f2df; }
        .error { background: #f8d7da; }

        a { color: #79583e; }

        form {
            margin-top: 20px;
            padding: 18px;
            background: #faf8f5;
            border-radius: 10px;
        }

        label {
            display: block;
            margin-top: 13px;
            font-weight: bold;
        }

        select, input[type="file"] {
            display: block;
            width: 100%;
            max-width: 400px;
            padding: 10px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background: white;
        }

        button {
            margin-top: 15px;
            padding: 11px 18px;
            border: none;
            border-radius: 6px;
            background: #79583e;
            color: white;
            cursor: pointer;
        }

        .note { color: #a83232; }
    </style>
</head>
<body>

<a href="{{ route('customer.dashboard') }}">← Kembali ke Katalog</a>

<h1>Pesanan Saya</h1>
<p>Lihat daftar pesanan dan status pembayarannya.</p>

@if(session('success'))
    <div class="message success">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="message error">{{ session('error') }}</div>
@endif

@if($errors->any())
    <div class="message error">
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

@forelse($orders as $order)
    <div class="order">
        <h3>{{ $order->order_code }}</h3>

        <p>Tanggal: {{ $order->created_at->format('d/m/Y H:i') }}</p>

        <p>Status pesanan:
            <span class="status">{{ ucfirst($order->status) }}</span>
        </p>

        <p>Status pembayaran:
            <span class="status">
                {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
            </span>
        </p>

        <h4>Produk:</h4>

        @foreach($order->items as $item)
            <p>
                {{ $item->product->name ?? 'Produk dihapus' }}
                — {{ $item->quantity }} x
                Rp{{ number_format($item->price, 0, ',', '.') }}
            </p>
        @endforeach

        <h3>
            Total: Rp{{ number_format($order->total_amount, 0, ',', '.') }}
        </h3>

        @if($order->payment_status === 'ditolak')
            <p class="note">
                Alasan penolakan: {{ $order->payment_note }}
            </p>
        @endif

        @if($order->payment_status === 'berhasil')
            <p><strong>Pembayaran sudah berhasil diverifikasi.</strong></p>
            <p>Tanggal pembayaran:
                {{ $order->paid_at?->format('d/m/Y H:i') ?? '-' }}
            </p>
        @elseif(in_array($order->payment_status, ['belum_dibayar', 'ditolak']))
            <form action="{{ route('customer.payment.submit', $order) }}"
                  method="POST"
                  enctype="multipart/form-data">
                @csrf

                <h4>Form Pembayaran</h4>

                <label for="payment_method_{{ $order->id }}">
                    Metode Pembayaran
                </label>

                <select name="payment_method"
                        id="payment_method_{{ $order->id }}" required>
                    <option value="">-- Pilih Metode --</option>
                    <option value="transfer_bank">Transfer Bank</option>
                    <option value="e_wallet">E-Wallet</option>
                </select>

                <label for="payment_proof_{{ $order->id }}">
                    Upload Bukti Pembayaran
                </label>

                <input type="file"
                       name="payment_proof"
                       id="payment_proof_{{ $order->id }}"
                       accept=".jpg,.jpeg,.png,.pdf"
                       required>

                <small>Format JPG, PNG, atau PDF. Maksimal 5 MB.</small>

                <br>
                <button type="submit">Kirim Bukti Pembayaran</button>
            </form>
        @else
            <p>
                Bukti pembayaran sudah dikirim.
                Silakan tunggu verifikasi dari bagian Keuangan.
            </p>
        @endif
    </div>
@empty
    <div class="order">
        <p>Belum ada pesanan.</p>
    </div>
@endforelse

</body>
</html>
