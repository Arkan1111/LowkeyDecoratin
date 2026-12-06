@extends('customer.layouts.app')

@section('title', 'Buat Reservasi Dekorasi - Lowkey Decoration')

@section('content')
<section class="lk-page-hero">
    <div>
        <span class="lk-eyebrow">RESERVASI ONLINE</span>
        <h1>Formulir Pemesanan Dekorasi</h1>
        <p>Lengkapi detail tanggal acara, lokasi venue, paket utama, dan konsep dekorasi pilihan Anda. Tim admin kami akan segera meninjau dan mengonfirmasi jadwal Anda.</p>
    </div>
    <a href="{{ route('customer.reservations.index') }}" class="lk-btn lk-btn-outline">
        Lihat Riwayat Reservasi Saya
    </a>
</section>

@if ($selectedInspiration)
    <div class="lk-alert lk-alert-success">
        Menggunakan referensi inspirasi: <strong>{{ $selectedInspiration->title }}</strong>. Catatan konsep dan paket rekomendasi telah disiapkan di bawah.
    </div>
@endif

<form action="{{ route('customer.reservations.store') }}" method="POST" id="reservationForm">
    @csrf

    <div class="lk-detail-grid">
        {{-- KOLOM KIRI: PILIHAN PAKET & DETAIL ACARA --}}
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <div class="lk-panel">
                <span class="lk-eyebrow">LANGKAH 1</span>
                <h2>Pilih Paket Dekorasi Utama</h2>

                @if ($packages->isEmpty())
                    <p style="color: var(--lk-muted);">Belum ada paket dekorasi aktif saat ini. Silakan hubungi admin.</p>
                @else
                    @foreach ($packages as $pkg)
                        @php
                            $isChecked = (string) old('package_id', $selectedPackage?->id) === (string) $pkg->id;
                        @endphp
                        <label class="lk-package-option">
                            <div class="lk-package-option-head">
                                <span class="lk-package-option-title">
                                    <input
                                        type="radio"
                                        name="package_id"
                                        value="{{ $pkg->id }}"
                                        data-price="{{ (float) $pkg->price }}"
                                        data-name="{{ $pkg->name }}"
                                        {{ $isChecked ? 'checked' : '' }}
                                        required>
                                    <span>{{ $pkg->name }}</span>
                                </span>
                                <strong style="color: var(--lk-forest); font-size: 16px;">
                                    Rp {{ number_format($pkg->price, 0, ',', '.') }}
                                </strong>
                            </div>
                            <p style="margin: 6px 0 0 24px; font-size: 13px; color: var(--lk-muted);">
                                {{ $pkg->tagline ?? $pkg->description ?? 'Paket dekorasi profesional Lowkey Decoration.' }}
                            </p>
                        </label>
                    @endforeach
                @endif

                @error('package_id')
                    <small class="lk-field-error">{{ $message }}</small>
                @enderror
            </div>

            @if ($addons->isNotEmpty())
                <div class="lk-panel">
                    <span class="lk-eyebrow">LANGKAH 2 (OPSIONAL)</span>
                    <h2>Tambahan Add-On Layanan</h2>
                    <p style="font-size: 13.5px; color: var(--lk-muted); margin-top: 0;">
                        Centang layanan tambahan jika ingin melengkapi paket dekorasi Anda.
                    </p>

                    @php
                        $oldAddons = array_map('strval', old('addon_ids', []));
                    @endphp
                    @foreach ($addons as $addon)
                        <label class="lk-package-option">
                            <div class="lk-package-option-head">
                                <span class="lk-package-option-title">
                                    <input
                                        type="checkbox"
                                        name="addon_ids[]"
                                        value="{{ $addon->id }}"
                                        data-price="{{ (float) $addon->price }}"
                                        data-name="{{ $addon->name }}"
                                        {{ in_array((string) $addon->id, $oldAddons, true) ? 'checked' : '' }}>
                                    <span>{{ $addon->name }}</span>
                                </span>
                                <strong style="color: var(--lk-gold-dark);">
                                    + Rp {{ number_format($addon->price, 0, ',', '.') }}
                                </strong>
                            </div>
                            @if ($addon->description)
                                <p style="margin: 6px 0 0 24px; font-size: 13px; color: var(--lk-muted);">
                                    {{ $addon->description }}
                                </p>
                            @endif
                        </label>
                    @endforeach
                </div>
            @endif

            <div class="lk-panel">
                <span class="lk-eyebrow">LANGKAH 3</span>
                <h2>Informasi Jadwal &amp; Lokasi Venue</h2>

                <div class="lk-grid-2">
                    <div class="lk-form-group">
                        <label for="event_date">Tanggal Acara *</label>
                        <input
                            type="date"
                            id="event_date"
                            name="event_date"
                            class="lk-input"
                            min="{{ date('Y-m-d') }}"
                            value="{{ old('event_date', $prefilledDate) }}"
                            required>
                        <small class="lk-form-hint">Maksimal 3 jadwal per hari. Tanggal penuh akan ditolak otomatis.</small>
                        @error('event_date')
                            <small class="lk-field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="lk-form-group">
                        <label for="event_time">Jam Mulai Acara (Opsional)</label>
                        <input
                            type="time"
                            id="event_time"
                            name="event_time"
                            class="lk-input"
                            value="{{ old('event_time', '10:00') }}">
                        @error('event_time')
                            <small class="lk-field-error">{{ $message }}</small>
                        @enderror
                    </div>
                </div>

                <div class="lk-form-group">
                    <label for="venue_name">Nama Gedung / Rumah / Venue *</label>
                    <input
                        type="text"
                        id="venue_name"
                        name="venue_name"
                        class="lk-input"
                        value="{{ old('venue_name') }}"
                        placeholder="Contoh: Gedung Serbaguna Kemang / Kediaman Mempelai"
                        required>
                    @error('venue_name')
                        <small class="lk-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="lk-form-group">
                    <label for="venue_address">Alamat Lengkap Lokasi Acara *</label>
                    <textarea
                        id="venue_address"
                        name="venue_address"
                        rows="3"
                        class="lk-textarea"
                        placeholder="Tuliskan alamat lengkap termasuk patokan dan kota..."
                        required>{{ old('venue_address') }}</textarea>
                    @error('venue_address')
                        <small class="lk-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="lk-form-group" style="margin-bottom: 0;">
                    <label for="concept_notes">Catatan Konsep / Permintaan Warna / Tema (Opsional)</label>
                    <textarea
                        id="concept_notes"
                        name="concept_notes"
                        rows="3"
                        class="lk-textarea"
                        placeholder="Contoh: Nuansa Sage Green & Warm Ivory, backdrop 4 meter, bunga dominan putih...">{{ old('concept_notes', $prefilledNotes) }}</textarea>
                    @error('concept_notes')
                        <small class="lk-field-error">{{ $message }}</small>
                    @enderror
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: RINGKASAN BIAYA --}}
        <aside class="lk-panel" style="position: sticky; top: 20px;">
            <span class="lk-eyebrow">RINGKASAN PESANAN</span>
            <h2>Estimasi Investasi</h2>

            <div id="summaryItems" style="border-top: 1px solid var(--lk-border); border-bottom: 1px solid var(--lk-border); padding: 14px 0; margin: 16px 0; font-size: 13.5px;">
                <p style="margin: 0; color: var(--lk-muted);">Silakan pilih paket utama terlebih dahulu.</p>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 8px;">
                <span style="font-size: 14px; color: var(--lk-muted);">Total Estimasi</span>
                <strong id="summaryTotal" style="font-family: Georgia, serif; font-size: 26px; color: var(--lk-forest);">
                    Rp 0
                </strong>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 18px; font-size: 13px; color: var(--lk-gold-dark);">
                <span>Estimasi DP Minimal (50%)</span>
                <strong id="summaryDp">Rp 0</strong>
            </div>

            @if (!empty($bookedDates))
                <div style="background: #fff6e8; border: 1px solid #f0d7af; border-radius: 10px; padding: 12px; margin-bottom: 16px; font-size: 12.5px; color: #7a5216;">
                    <strong>Tanggal Kuota Penuh:</strong>
                    <span>{{ implode(', ', array_map(fn ($d) => \Carbon\Carbon::parse($d)->format('d M Y'), $bookedDates)) }}</span>
                </div>
            @endif

            <button type="submit" class="lk-btn lk-btn-primary" style="width: 100%; padding: 13px 20px;" {{ $packages->isEmpty() ? 'disabled' : '' }}>
                Kirim Pengajuan Reservasi →
            </button>

            <p style="margin: 12px 0 0; font-size: 12px; color: var(--lk-muted); line-height: 1.6;">
                Setelah pengajuan tersimpan, Anda akan diarahkan ke halaman detail reservasi untuk instruksi transfer dan unggah bukti DP.
            </p>
        </aside>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('reservationForm');
    if (!form) return;

    const summaryItems = document.getElementById('summaryItems');
    const summaryTotal = document.getElementById('summaryTotal');
    const summaryDp = document.getElementById('summaryDp');

    function formatRupiah(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function updateSummary() {
        const selectedPkg = form.querySelector('input[name="package_id"]:checked');
        const selectedAddons = form.querySelectorAll('input[name="addon_ids[]"]:checked');

        let html = '';
        let total = 0;

        if (selectedPkg) {
            const pkgPrice = parseFloat(selectedPkg.dataset.price || 0);
            total += pkgPrice;
            html += `<div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                <span><strong>${selectedPkg.dataset.name}</strong></span>
                <span>${formatRupiah(pkgPrice)}</span>
            </div>`;
        } else {
            html = '<p style="margin:0;color:#766c62;">Silakan pilih paket utama terlebih dahulu.</p>';
        }

        selectedAddons.forEach(function (addon) {
            const addonPrice = parseFloat(addon.dataset.price || 0);
            total += addonPrice;
            html += `<div style="display:flex;justify-content:space-between;margin-bottom:6px;color:#5c5248;">
                <span>+ ${addon.dataset.name}</span>
                <span>${formatRupiah(addonPrice)}</span>
            </div>`;
        });

        summaryItems.innerHTML = html;
        summaryTotal.textContent = formatRupiah(total);
        summaryDp.textContent = formatRupiah(total * 0.5);
    }

    form.addEventListener('change', updateSummary);
    updateSummary();
});
</script>
@endpush
