@extends('customer.layouts.app')

@section('title', 'Detail Reservasi #' . $reservation->reservation_code . ' - Lowkey Decoration')

@section('content')
@php
    $steps = [
        'menunggu' => 'Menunggu',
        'diterima' => 'Diterima',
        'dp_dibayar' => 'DP Dibayar',
        'lunas' => 'Lunas',
        'pengerjaan' => 'Pengerjaan',
        'selesai' => 'Selesai',
    ];
    $stepKeys = array_keys($steps);
    $currentStepIndex = array_search($reservation->status, $stepKeys, true);
    $canUploadPayment = !in_array($reservation->status, ['dibatalkan', 'lunas', 'pengerjaan', 'selesai'], true)
        && !$hasPendingPayment
        && $remainingBalance > 0;
@endphp

<div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px;">
    <a href="{{ route('customer.reservations.index') }}" class="lk-btn lk-btn-outline">← Kembali ke Riwayat Reservasi</a>

    @if ($reservation->status === 'menunggu' && $reservation->payments->whereIn('status', ['menunggu_verifikasi', 'valid'])->isEmpty())
        <form action="{{ route('customer.reservations.cancel', $reservation) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pengajuan reservasi ini?');" style="margin: 0;">
            @csrf
            @method('PATCH')
            <button type="submit" class="lk-btn lk-btn-danger">Batalkan Reservasi</button>
        </form>
    @endif

    @if ($reservation->status === 'selesai' && !$reservation->reviews()->where('user_id', Auth::id())->exists())
        <a href="{{ route('reservations.reviews.create', $reservation) }}" class="lk-btn lk-btn-primary">Beri Ulasan</a>
    @elseif ($reservation->status === 'selesai' && $reservation->reviews()->where('user_id', Auth::id())->exists())
        <a href="{{ route('reservations.reviews.show', $reservation) }}" class="lk-btn lk-btn-outline">Lihat Ulasan Saya</a>
    @endif
</div>

<section class="lk-panel" style="margin-bottom: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap;">
        <div>
            <span class="lk-eyebrow">DETAIL RESERVASI</span>
            <h1 style="margin: 0; font-family: Georgia, serif; color: var(--lk-forest); font-size: 30px;">
                #{{ $reservation->reservation_code }}
            </h1>
        </div>
        <span class="lk-status-badge lk-status-{{ $reservation->status }}" style="font-size: 13px; padding: 7px 15px;">
            {{ $steps[$reservation->status] ?? ucfirst(str_replace('_', ' ', $reservation->status)) }}
        </span>
    </div>

    @if ($reservation->status === 'dibatalkan')
        <div class="lk-alert lk-alert-error" style="margin-top: 16px; margin-bottom: 0;">
            Reservasi ini berstatus <strong>Dibatalkan</strong>. Jika ada kekeliruan, silakan hubungi tim Lowkey Decoration atau buat pengajuan baru.
        </div>
    @else
        <div class="lk-timeline" aria-label="Progres Status Reservasi">
            @foreach ($steps as $key => $label)
                @php
                    $idx = array_search($key, $stepKeys, true);
                    $stateClass = '';
                    if ($currentStepIndex !== false) {
                        if ($idx < $currentStepIndex) {
                            $stateClass = 'done';
                        } elseif ($idx === $currentStepIndex) {
                            $stateClass = 'current';
                        }
                    }
                @endphp
                <div class="lk-timeline-step {{ $stateClass }}">{{ $label }}</div>
            @endforeach
        </div>
    @endif
</section>

<section class="lk-detail-grid">
    {{-- KOLOM KIRI: INFORMASI ACARA, PAKET, & RIWAYAT PEMBAYARAN --}}
    <div style="display: flex; flex-direction: column; gap: 24px;">
        <div class="lk-panel">
            <h2>Informasi Acara &amp; Lokasi</h2>
            <div class="lk-grid-2" style="gap: 16px; font-size: 14px;">
                <div>
                    <small style="display: block; color: var(--lk-muted); font-size: 11px;">TANGGAL ACARA</small>
                    <strong>{{ $reservation->event_date->translatedFormat('l, d F Y') }}</strong>
                </div>
                <div>
                    <small style="display: block; color: var(--lk-muted); font-size: 11px;">JAM ACARA</small>
                    <strong>{{ $reservation->event_time ? substr($reservation->event_time, 0, 5) . ' WIB' : 'Akan dikonfirmasi' }}</strong>
                </div>
                <div>
                    <small style="display: block; color: var(--lk-muted); font-size: 11px;">NAMA VENUE</small>
                    <strong>{{ $reservation->venue_name ?? '-' }}</strong>
                </div>
                <div>
                    <small style="display: block; color: var(--lk-muted); font-size: 11px;">ALAMAT LENGKAP</small>
                    <strong>{{ $reservation->venue_address }}</strong>
                </div>
            </div>

            @if ($reservation->concept_notes)
                <div style="margin-top: 16px; padding: 14px; background: #fbf8f4; border-radius: 12px; border: 1px solid var(--lk-border);">
                    <small style="display: block; color: var(--lk-gold-dark); font-weight: 700; font-size: 11px; margin-bottom: 4px;">
                        CATATAN KONSEP DEKORASI
                    </small>
                    <p style="margin: 0; font-size: 13.5px; line-height: 1.6;">{{ $reservation->concept_notes }}</p>
                </div>
            @endif
        </div>

        <div class="lk-panel">
            <h2>Rincian Paket &amp; Layanan</h2>
            <div class="lk-table-wrap">
                <table class="lk-table">
                    <thead>
                        <tr>
                            <th>Item Layanan</th>
                            <th>Tipe</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservation->details as $detail)
                            <tr>
                                <td><strong>{{ $detail->package->name ?? 'Paket Dekorasi' }}</strong></td>
                                <td>{{ ($detail->package->type ?? 'package') === 'addon' ? 'Add-On' : 'Paket Utama' }}</td>
                                <td>{{ $detail->quantity }}</td>
                                <td><strong>Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="text-align: right; font-weight: 700;">Total Tagihan</td>
                            <td><strong style="color: var(--lk-forest); font-size: 16px;">Rp {{ number_format($reservation->total_amount, 0, ',', '.') }}</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="lk-panel">
            <h2>Riwayat Pembayaran</h2>

            @if ($reservation->payments->isEmpty())
                <p style="margin: 0; color: var(--lk-muted); font-size: 14px;">
                    Belum ada bukti pembayaran yang diunggah untuk reservasi ini.
                </p>
            @else
                <div class="lk-table-wrap">
                    <table class="lk-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Bank / Pengirim</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th>Bukti</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reservation->payments as $payment)
                                <tr>
                                    <td>{{ $payment->created_at->translatedFormat('d M Y H:i') }}</td>
                                    <td style="text-transform: uppercase; font-weight: 600;">{{ $payment->payment_type }}</td>
                                    <td>
                                        <strong>{{ $payment->bank_name ?? '-' }}</strong>
                                        <div style="font-size: 12px; color: var(--lk-muted);">{{ $payment->sender_name }}</div>
                                    </td>
                                    <td><strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong></td>
                                    <td>
                                        <span class="lk-status-badge lk-status-{{ $payment->status }}">
                                            {{ str_replace('_', ' ', $payment->status) }}
                                        </span>
                                        @if ($payment->status === 'ditolak' && $payment->rejection_reason)
                                            <div style="font-size: 12px; color: #9c2323; margin-top: 4px;">
                                                Alasan: {{ $payment->rejection_reason }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ asset('storage/' . $payment->proof_image) }}" target="_blank" rel="noopener noreferrer" class="lk-btn lk-btn-outline" style="padding: 6px 10px; font-size: 12px;">
                                            Lihat File
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- KOLOM KANAN: INSTRUKSI & UPLOAD PEMBAYARAN --}}
    <aside style="display: flex; flex-direction: column; gap: 24px;">
        <div class="lk-panel">
            <span class="lk-eyebrow">RINGKASAN TAGIHAN</span>
            <h2>Status Pembayaran</h2>

            <div style="display: flex; flex-direction: column; gap: 10px; font-size: 14px; margin-bottom: 18px;">
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--lk-muted);">Total Tagihan</span>
                    <strong>Rp {{ number_format($reservation->total_amount, 0, ',', '.') }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--lk-muted);">Sudah Terverifikasi</span>
                    <strong style="color: #176639;">Rp {{ number_format($verifiedPaid, 0, ',', '.') }}</strong>
                </div>
                @if ($pendingPaid > 0)
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--lk-muted);">Menunggu Verifikasi</span>
                        <strong style="color: #8c5c00;">Rp {{ number_format($pendingPaid, 0, ',', '.') }}</strong>
                    </div>
                @endif
                <div style="display: flex; justify-content: space-between; padding-top: 10px; border-top: 1px solid var(--lk-border);">
                    <strong>Sisa Tagihan</strong>
                    <strong style="font-size: 20px; color: var(--lk-forest); font-family: Georgia, serif;">
                        Rp {{ number_format($remainingBalance, 0, ',', '.') }}
                    </strong>
                </div>
            </div>

            <div class="lk-eyebrow" style="margin-top: 8px;">REKENING PEMBAYARAN RESMI</div>
            <div class="lk-bank-grid">
                <div class="lk-bank-card">
                    <small>TRANSFER BANK BCA</small>
                    <strong>1234 5678 90</strong>
                    <span style="font-size: 12px; color: var(--lk-muted);">a.n. Lowkey Decoration</span>
                </div>
                <div class="lk-bank-card">
                    <small>TRANSFER MANDIRI</small>
                    <strong>1330 0098 7654</strong>
                    <span style="font-size: 12px; color: var(--lk-muted);">a.n. Lowkey Decoration</span>
                </div>
                <div class="lk-bank-card">
                    <small>E-WALLET GOPAY / OVO</small>
                    <strong>0812-3456-7890</strong>
                    <span style="font-size: 12px; color: var(--lk-muted);">a.n. Lowkey Decoration</span>
                </div>
                <div class="lk-bank-card">
                    <small>ATURAN DP &amp; PELUNASAN</small>
                    <strong style="font-size: 13.5px;">DP Min. 50%</strong>
                    <span style="font-size: 12px; color: var(--lk-muted);">Pelunasan maks. H-3 acara</span>
                </div>
            </div>
        </div>

        @if ($canUploadPayment)
            <div class="lk-panel">
                <span class="lk-eyebrow">KONFIRMASI TRANSFER</span>
                <h2>Unggah Bukti Pembayaran</h2>

                <form action="{{ route('customer.reservations.payments.store', $reservation) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="lk-form-group">
                        <label for="payment_type">Jenis Pembayaran *</label>
                        <select name="payment_type" id="payment_type" class="lk-select" required>
                            @if ($verifiedPaid <= 0)
                                <option value="dp" {{ old('payment_type') === 'dp' ? 'selected' : '' }}>Down Payment (DP)</option>
                            @endif
                            <option value="pelunasan" {{ old('payment_type', $verifiedPaid > 0 ? 'pelunasan' : '') === 'pelunasan' ? 'selected' : '' }}>Pelunasan</option>
                        </select>
                        @error('payment_type')
                            <small class="lk-field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="lk-form-group">
                        <label for="amount">Nominal Transfer (Rp) *</label>
                        <input
                            type="number"
                            name="amount"
                            id="amount"
                            class="lk-input"
                            min="10000"
                            max="{{ (int) $remainingBalance }}"
                            value="{{ old('amount', (int) $suggestedDp) }}"
                            required>
                        <small class="lk-form-hint">Saran DP 50% / sisa tagihan: Rp {{ number_format($suggestedDp, 0, ',', '.') }}</small>
                        @error('amount')
                            <small class="lk-field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="lk-form-group">
                        <label for="bank_name">Metode / Bank Tujuan *</label>
                        <select name="bank_name" id="bank_name" class="lk-select" required>
                            <option value="">Pilih Bank / E-Wallet</option>
                            @foreach (['BCA', 'Mandiri', 'BNI', 'BRI', 'GoPay', 'OVO', 'QRIS'] as $bank)
                                <option value="{{ $bank }}" {{ old('bank_name') === $bank ? 'selected' : '' }}>{{ $bank }}</option>
                            @endforeach
                        </select>
                        @error('bank_name')
                            <small class="lk-field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="lk-form-group">
                        <label for="sender_name">Nama Pengirim Rekening / Akun *</label>
                        <input
                            type="text"
                            name="sender_name"
                            id="sender_name"
                            class="lk-input"
                            value="{{ old('sender_name', Auth::user()->name) }}"
                            placeholder="Nama sesuai rekening pengirim"
                            required>
                        @error('sender_name')
                            <small class="lk-field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="lk-form-group">
                        <label for="proof_image">Bukti Transfer (JPG, PNG, PDF maks. 5MB) *</label>
                        <input
                            type="file"
                            name="proof_image"
                            id="proof_image"
                            class="lk-input"
                            accept=".jpg,.jpeg,.png,.pdf"
                            required>
                        @error('proof_image')
                            <small class="lk-field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <button type="submit" class="lk-btn lk-btn-primary" style="width: 100%; padding: 13px 20px;">
                        Kirim Bukti Pembayaran →
                    </button>
                </form>
            </div>
        @elseif ($hasPendingPayment)
            <div class="lk-alert lk-alert-success">
                Bukti pembayaran Anda sedang dalam antrean verifikasi oleh tim keuangan kami.
            </div>
        @elseif ($remainingBalance <= 0 && $reservation->status !== 'dibatalkan')
            <div class="lk-alert lk-alert-success">
                Seluruh tagihan untuk reservasi ini sudah lunas terverifikasi. Terima kasih!
            </div>
        @endif
    </aside>
</section>
@endsection
