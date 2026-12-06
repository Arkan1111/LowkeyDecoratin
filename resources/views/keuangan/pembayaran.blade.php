
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Pembayaran - LowkeyDecoratin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f6fa;
            color: #292929;
        }

        .container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 27px;
        }

        .subtitle {
            color: #777;
            margin: 0;
        }

        .back {
            display: inline-block;
            padding: 11px 17px;
            background: #292929;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .message {
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 15px;
            background: #e2f6e8;
            color: #176b32;
        }

        .error {
            background: #ffe5e5;
            color: #a32323;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 18px;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }

        .card h3 {
            margin: 0 0 15px;
        }

        .details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .detail {
            background: #f7f7f7;
            padding: 12px;
            border-radius: 7px;
            overflow-wrap: anywhere;
        }

        .detail small {
            color: #777;
            display: block;
            margin-bottom: 6px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            background: #fff0ce;
            color: #946200;
        }

        .proof {
            display: inline-block;
            margin: 5px 0 15px;
            padding: 11px 15px;
            background: #292929;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        .proof:hover {
            background: #444;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }

        button {
            border: 0;
            padding: 11px 17px;
            border-radius: 6px;
            color: white;
            cursor: pointer;
            font-weight: bold;
        }

        .approve {
            background: #198754;
        }

        .reject {
            background: #dc3545;
        }

        textarea {
            width: 100%;
            min-height: 75px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-family: Arial, sans-serif;
            margin-top: 8px;
        }

        .empty {
            background: white;
            padding: 35px;
            text-align: center;
            border-radius: 10px;
            color: #777;
        }

        @media(max-width: 600px) {
            .container {
                margin: 20px auto;
                padding: 0 12px;
            }

            .card {
                padding: 16px;
            }
        }
    </style>
</head>

<body>
<div class="container">

    <div class="header">
        <div>
            <h1>Verifikasi Pembayaran</h1>
            <p class="subtitle">
                Kelola dan periksa bukti pembayaran customer.
            </p>
        </div>

        <a href="{{ route('keuangan.dashboard') }}" class="back">
            Kembali ke Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="message">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="message error">
            {{ session('error') }}
        </div>
    @endif

    @if(isset($reservationPayments) && $reservationPayments->isNotEmpty())
        <h2 style="margin: 0 0 14px; font-size: 20px;">Pembayaran Reservasi Dekorasi</h2>

        @foreach($reservationPayments as $rPayment)
            <div class="card">
                <h3>
                    Reservasi #{{ $rPayment->reservation->reservation_code ?? $rPayment->reservation_id }}
                    ({{ strtoupper($rPayment->payment_type) }})
                </h3>

                <div class="details">
                    <div class="detail">
                        <small>Nama Customer</small>
                        <strong>{{ $rPayment->user->name ?? 'Customer' }}</strong>
                    </div>
                    <div class="detail">
                        <small>Nominal Transfer</small>
                        <strong>Rp {{ number_format((float) $rPayment->amount, 0, ',', '.') }}</strong>
                    </div>
                    <div class="detail">
                        <small>Bank / Pengirim</small>
                        <strong>{{ $rPayment->bank_name ?? '-' }} — {{ $rPayment->sender_name ?? '-' }}</strong>
                    </div>
                    <div class="detail">
                        <small>Status Verifikasi</small>
                        <span class="status">{{ ucfirst(str_replace('_', ' ', $rPayment->status)) }}</span>
                    </div>
                </div>

                @if($rPayment->proof_image)
                    <a class="proof"
                       href="{{ asset('storage/' . $rPayment->proof_image) }}"
                       target="_blank"
                       rel="noopener noreferrer">
                        Lihat / Unduh Bukti Pembayaran
                    </a>
                @endif

                @if($rPayment->status === 'menunggu_verifikasi')
                    <div class="actions">
                        <form
                            action="{{ route('keuangan.pembayaran.reservation.approve', $rPayment->id) }}"
                            method="POST"
                            onsubmit="return confirm('Yakin ingin menyetujui pembayaran reservasi ini?')">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="approve">Setujui Pembayaran</button>
                        </form>
                    </div>

                    <form
                        action="{{ route('keuangan.pembayaran.reservation.reject', $rPayment->id) }}"
                        method="POST"
                        style="margin-top:18px;"
                        onsubmit="return confirm('Yakin ingin menolak pembayaran reservasi ini?')">
                        @csrf
                        @method('PUT')
                        <label><strong>Alasan Penolakan</strong></label>
                        <textarea name="rejection_reason" required maxlength="1000" placeholder="Tuliskan alasan penolakan..."></textarea>
                        <div class="actions">
                            <button type="submit" class="reject">Tolak Pembayaran</button>
                        </div>
                    </form>
                @elseif($rPayment->status === 'valid')
                    <p style="color:#198754;font-weight:bold;">Pembayaran reservasi sudah diverifikasi.</p>
                @elseif($rPayment->status === 'ditolak')
                    <p style="color:#dc3545;font-weight:bold;">Pembayaran ditolak: {{ $rPayment->rejection_reason }}</p>
                @endif
            </div>
        @endforeach

        <hr style="margin: 28px 0; border: 0; border-top: 1px solid #e1e4ea;">
    @endif

    @if($orders->isEmpty() && (!isset($reservationPayments) || $reservationPayments->isEmpty()))

        <div class="empty">
            <h3>Belum Ada Pembayaran</h3>
            <p>Bukti pembayaran dari customer akan muncul di halaman ini.</p>
        </div>

    @else

        @foreach($orders as $order)

            <div class="card">

                <h3>
                    Pesanan #{{ $order->order_code ?? $order->id }}
                </h3>

                <div class="details">

                    <div class="detail">
                        <small>Nama Customer</small>
                        <strong>{{ $order->user->name ?? 'Customer' }}</strong>
                    </div>

                    <div class="detail">
                        <small>Email</small>
                        <strong>{{ $order->user->email ?? '-' }}</strong>
                    </div>

                    <div class="detail">
                        <small>Total Pembayaran</small>
                        <strong>
                            Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
                        </strong>
                    </div>

                    <div class="detail">
                        <small>Metode Pembayaran</small>
                        <strong>
                            {{ $order->payment_method === 'transfer_bank' ? 'Transfer Bank' : 'E-Wallet' }}
                        </strong>
                    </div>

                    <div class="detail">
                        <small>Status Pembayaran</small>
                        <span class="status">
                            {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                        </span>
                    </div>

                </div>

                <h4>Produk Pesanan</h4>

                @if($order->items->isNotEmpty())
                    <ul>
                        @foreach($order->items as $item)
                            <li>
                                {{ $item->product->name ?? 'Produk' }}
                                — {{ $item->quantity ?? 0 }} pcs
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p>Detail produk tidak tersedia.</p>
                @endif

                <h4>Bukti Pembayaran</h4>

                @if($order->payment_proof)

                    @php
                        $proofUrl = url('/storage/' . $order->payment_proof);
                    @endphp

                    <a class="proof"
                       href="{{ $proofUrl }}"
                       target="_blank"
                       rel="noopener noreferrer">
                        Lihat / Unduh Bukti Pembayaran
                    </a>

                @else
                    <p>Bukti pembayaran tidak tersedia.</p>
                @endif

                @if($order->payment_status === 'menunggu_verifikasi')

                    <div class="actions">
                        <form
                            action="{{ route('keuangan.pembayaran.approve', $order->id) }}"
                            method="POST"
                            onsubmit="return confirm('Yakin ingin menyetujui pembayaran ini?')">

                            @csrf
                            @method('PUT')

                            <button type="submit" class="approve">
                                Setujui Pembayaran
                            </button>
                        </form>
                    </div>

                    <form
                        action="{{ route('keuangan.pembayaran.reject', $order->id) }}"
                        method="POST"
                        style="margin-top:18px;"
                        onsubmit="return confirm('Yakin ingin menolak pembayaran ini?')">

                        @csrf
                        @method('PUT')

                        <label>
                            <strong>Alasan Penolakan</strong>
                        </label>

                        <textarea
                            name="payment_note"
                            required
                            maxlength="1000"
                            placeholder="Tuliskan alasan penolakan..."></textarea>

                        <div class="actions">
                            <button type="submit" class="reject">
                                Tolak Pembayaran
                            </button>
                        </div>
                    </form>

                @elseif($order->payment_status === 'berhasil')

                    <p style="color:#198754;font-weight:bold;">
                        Pembayaran sudah diverifikasi.
                    </p>

                @elseif($order->payment_status === 'ditolak')

                    <p style="color:#dc3545;font-weight:bold;">
                        Pembayaran ditolak:
                        {{ $order->payment_note }}
                    </p>

                @endif

            </div>

        @endforeach

    @endif

</div>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Pembayaran - LowkeyDecoratin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f6fa;
            color: #292929;
        }

        .container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 27px;
        }

        .subtitle {
            color: #777;
            margin: 0;
        }

        .back {
            display: inline-block;
            padding: 11px 17px;
            background: #292929;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .message {
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 15px;
            background: #e2f6e8;
            color: #176b32;
        }

        .error {
            background: #ffe5e5;
            color: #a32323;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 18px;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }

        .card h3 {
            margin: 0 0 15px;
        }

        .details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .detail {
            background: #f7f7f7;
            padding: 12px;
            border-radius: 7px;
            overflow-wrap: anywhere;
        }

        .detail small {
            color: #777;
            display: block;
            margin-bottom: 6px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            background: #fff0ce;
            color: #946200;
        }

        .proof {
            display: inline-block;
            margin: 5px 0 15px;
            padding: 11px 15px;
            background: #292929;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        .proof:hover {
            background: #444;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }

        button {
            border: 0;
            padding: 11px 17px;
            border-radius: 6px;
            color: white;
            cursor: pointer;
            font-weight: bold;
        }

        .approve {
            background: #198754;
        }

        .reject {
            background: #dc3545;
        }

        textarea {
            width: 100%;
            min-height: 75px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-family: Arial, sans-serif;
            margin-top: 8px;
        }

        .empty {
            background: white;
            padding: 35px;
            text-align: center;
            border-radius: 10px;
            color: #777;
        }

        @media(max-width: 600px) {
            .container {
                margin: 20px auto;
                padding: 0 12px;
            }

            .card {
                padding: 16px;
            }
        }
    </style>
</head>

<body>
<div class="container">

    <div class="header">
        <div>
            <h1>Verifikasi Pembayaran</h1>
            <p class="subtitle">
                Kelola dan periksa bukti pembayaran customer.
            </p>
        </div>

        <a href="{{ route('keuangan.dashboard') }}" class="back">
            Kembali ke Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="message">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="message error">
            {{ session('error') }}
        </div>
    @endif

    @if(isset($reservationPayments) && $reservationPayments->isNotEmpty())
        <h2 style="margin: 0 0 14px; font-size: 20px;">Pembayaran Reservasi Dekorasi</h2>

        @foreach($reservationPayments as $rPayment)
            <div class="card">
                <h3>
                    Reservasi #{{ $rPayment->reservation->reservation_code ?? $rPayment->reservation_id }}
                    ({{ strtoupper($rPayment->payment_type) }})
                </h3>

                <div class="details">
                    <div class="detail">
                        <small>Nama Customer</small>
                        <strong>{{ $rPayment->user->name ?? 'Customer' }}</strong>
                    </div>
                    <div class="detail">
                        <small>Nominal Transfer</small>
                        <strong>Rp {{ number_format((float) $rPayment->amount, 0, ',', '.') }}</strong>
                    </div>
                    <div class="detail">
                        <small>Bank / Pengirim</small>
                        <strong>{{ $rPayment->bank_name ?? '-' }} — {{ $rPayment->sender_name ?? '-' }}</strong>
                    </div>
                    <div class="detail">
                        <small>Status Verifikasi</small>
                        <span class="status">{{ ucfirst(str_replace('_', ' ', $rPayment->status)) }}</span>
                    </div>
                </div>

                @if($rPayment->proof_image)
                    <a class="proof"
                       href="{{ asset('storage/' . $rPayment->proof_image) }}"
                       target="_blank"
                       rel="noopener noreferrer">
                        Lihat / Unduh Bukti Pembayaran
                    </a>
                @endif

                @if($rPayment->status === 'menunggu_verifikasi')
                    <div class="actions">
                        <form
                            action="{{ route('keuangan.pembayaran.reservation.approve', $rPayment->id) }}"
                            method="POST"
                            onsubmit="return confirm('Yakin ingin menyetujui pembayaran reservasi ini?')">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="approve">Setujui Pembayaran</button>
                        </form>
                    </div>

                    <form
                        action="{{ route('keuangan.pembayaran.reservation.reject', $rPayment->id) }}"
                        method="POST"
                        style="margin-top:18px;"
                        onsubmit="return confirm('Yakin ingin menolak pembayaran reservasi ini?')">
                        @csrf
                        @method('PUT')
                        <label><strong>Alasan Penolakan</strong></label>
                        <textarea name="rejection_reason" required maxlength="1000" placeholder="Tuliskan alasan penolakan..."></textarea>
                        <div class="actions">
                            <button type="submit" class="reject">Tolak Pembayaran</button>
                        </div>
                    </form>
                @elseif($rPayment->status === 'valid')
                    <p style="color:#198754;font-weight:bold;">Pembayaran reservasi sudah diverifikasi.</p>
                @elseif($rPayment->status === 'ditolak')
                    <p style="color:#dc3545;font-weight:bold;">Pembayaran ditolak: {{ $rPayment->rejection_reason }}</p>
                @endif
            </div>
        @endforeach

        <hr style="margin: 28px 0; border: 0; border-top: 1px solid #e1e4ea;">
    @endif

    @if($orders->isEmpty() && (!isset($reservationPayments) || $reservationPayments->isEmpty()))

        <div class="empty">
            <h3>Belum Ada Pembayaran</h3>
            <p>Bukti pembayaran dari customer akan muncul di halaman ini.</p>
        </div>

    @else

        @foreach($orders as $order)

            <div class="card">

                <h3>
                    Pesanan #{{ $order->order_code ?? $order->id }}
                </h3>

                <div class="details">

                    <div class="detail">
                        <small>Nama Customer</small>
                        <strong>{{ $order->user->name ?? 'Customer' }}</strong>
                    </div>

                    <div class="detail">
                        <small>Email</small>
                        <strong>{{ $order->user->email ?? '-' }}</strong>
                    </div>

                    <div class="detail">
                        <small>Total Pembayaran</small>
                        <strong>
                            Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
                        </strong>
                    </div>

                    <div class="detail">
                        <small>Metode Pembayaran</small>
                        <strong>
                            {{ $order->payment_method === 'transfer_bank' ? 'Transfer Bank' : 'E-Wallet' }}
                        </strong>
                    </div>

                    <div class="detail">
                        <small>Status Pembayaran</small>
                        <span class="status">
                            {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                        </span>
                    </div>

                </div>

                <h4>Produk Pesanan</h4>

                @if($order->items->isNotEmpty())
                    <ul>
                        @foreach($order->items as $item)
                            <li>
                                {{ $item->product->name ?? 'Produk' }}
                                — {{ $item->quantity ?? 0 }} pcs
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p>Detail produk tidak tersedia.</p>
                @endif

                <h4>Bukti Pembayaran</h4>

                @if($order->payment_proof)

                    @php
                        $proofUrl = url('/storage/' . $order->payment_proof);
                    @endphp

                    <a class="proof"
                       href="{{ $proofUrl }}"
                       target="_blank"
                       rel="noopener noreferrer">
                        Lihat / Unduh Bukti Pembayaran
                    </a>

                @else
                    <p>Bukti pembayaran tidak tersedia.</p>
                @endif

                @if($order->payment_status === 'menunggu_verifikasi')

                    <div class="actions">
                        <form
                            action="{{ route('keuangan.pembayaran.approve', $order->id) }}"
                            method="POST"
                            onsubmit="return confirm('Yakin ingin menyetujui pembayaran ini?')">

                            @csrf
                            @method('PUT')

                            <button type="submit" class="approve">
                                Setujui Pembayaran
                            </button>
                        </form>
                    </div>

                    <form
                        action="{{ route('keuangan.pembayaran.reject', $order->id) }}"
                        method="POST"
                        style="margin-top:18px;"
                        onsubmit="return confirm('Yakin ingin menolak pembayaran ini?')">

                        @csrf
                        @method('PUT')

                        <label>
                            <strong>Alasan Penolakan</strong>
                        </label>

                        <textarea
                            name="payment_note"
                            required
                            maxlength="1000"
                            placeholder="Tuliskan alasan penolakan..."></textarea>

                        <div class="actions">
                            <button type="submit" class="reject">
                                Tolak Pembayaran
                            </button>
                        </div>
                    </form>

                @elseif($order->payment_status === 'berhasil')

                    <p style="color:#198754;font-weight:bold;">
                        Pembayaran sudah diverifikasi.
                    </p>

                @elseif($order->payment_status === 'ditolak')

                    <p style="color:#dc3545;font-weight:bold;">
                        Pembayaran ditolak:
                        {{ $order->payment_note }}
                    </p>

                @endif

            </div>

        @endforeach

    @endif

</div>
</body>
</html>
