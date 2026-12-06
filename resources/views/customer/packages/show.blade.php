@extends('customer.layouts.app')

@section('title', $package->name . ' - Lowkey Decoration')

@section('content')
<div style="margin-bottom: 18px;">
    <a href="{{ route('customer.packages') }}" class="lk-btn lk-btn-outline">← Kembali ke Katalog Paket</a>
</div>

<section class="lk-detail-grid">
    <div class="lk-panel">
        @php
            $primaryImage = $package->images->firstWhere('is_primary', true) ?? $package->images->first();
            $features = is_array($package->features) ? $package->features : [];
        @endphp

        <div class="lk-gallery-main">
            @if ($primaryImage)
                <img src="{{ asset('storage/' . $primaryImage->image_path) }}" alt="{{ $package->name }}" id="mainPackageImg">
            @else
                <div class="lk-card-placeholder" style="font-size: 28px;">{{ $package->name }}</div>
            @endif
        </div>

        @if ($package->images->count() > 1)
            <div class="lk-gallery-thumbs">
                @foreach ($package->images as $img)
                    <img
                        src="{{ asset('storage/' . $img->image_path) }}"
                        alt="{{ $package->name }}"
                        style="cursor: pointer;"
                        onclick="document.getElementById('mainPackageImg').src = this.src">
                @endforeach
            </div>
        @endif

        <div style="margin-top: 24px;">
            <span class="lk-eyebrow">DESKRIPSI &amp; KONSEP</span>
            <h2>Tentang {{ $package->name }}</h2>
            <p style="color: var(--lk-muted); line-height: 1.75; font-size: 14.5px;">
                {{ $package->description ?? 'Paket dekorasi profesional yang dirancang oleh tim Lowkey Decoration untuk menghadirkan nuansa elegan, rapi, dan berkesan pada acara Anda.' }}
            </p>
        </div>

        @if (!empty($features))
            <div style="margin-top: 24px;">
                <h3>Fasilitas yang Termasuk</h3>
                <ul class="lk-feature-list">
                    @foreach ($features as $feature)
                        <li>{{ $feature }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <aside class="lk-panel">
        <span class="lk-tag">{{ $package->category->name ?? ($package->type === 'addon' ? 'Add-On' : 'Paket Utama') }}</span>
        <h1 style="margin: 0 0 8px; font-family: Georgia, serif; color: var(--lk-forest); font-size: 30px;">
            {{ $package->name }}
        </h1>
        @if ($package->tagline)
            <p style="margin: 0 0 18px; color: var(--lk-muted); font-size: 14px;">{{ $package->tagline }}</p>
        @endif

        <div class="lk-price-row" style="padding: 16px; background: #fbf8f4; border-radius: 12px; border: 1px solid var(--lk-border);">
            <small style="display: block; font-size: 11px; color: var(--lk-muted); text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 4px;">
                Investasi Paket
            </small>
            <strong style="font-size: 28px;">Rp {{ number_format($package->price, 0, ',', '.') }}</strong>
            @if ($package->normal_price && $package->normal_price > $package->price)
                <span>Rp {{ number_format($package->normal_price, 0, ',', '.') }}</span>
            @endif
        </div>

        <div style="margin: 18px 0; font-size: 13.5px; color: var(--lk-muted); line-height: 1.7;">
            <strong style="color: var(--lk-espresso); display: block; margin-bottom: 6px;">Ketentuan Booking:</strong>
            • DP minimal 50% setelah reservasi dikonfirmasi.<br>
            • Pelunasan dilakukan maksimal H-3 sebelum acara.<br>
            • Termasuk konsultasi penyesuaian warna &amp; tata letak venue.
        </div>

        <div style="display: flex; flex-direction: column; gap: 10px;">
            @if ($package->type === 'package')
                <a href="{{ route('customer.reservations.create', ['paket' => $package->slug]) }}" class="lk-btn lk-btn-primary">
                    Pesan Paket Ini Sekarang →
                </a>
            @else
                <a href="{{ route('customer.reservations.create') }}" class="lk-btn lk-btn-primary">
                    Tambahkan ke Reservasi Baru →
                </a>
            @endif

            <a href="{{ route('customer.cek-kuota') }}" class="lk-btn lk-btn-outline">
                Cek Ketersediaan Tanggal
            </a>

            <a href="https://wa.me/6281234567890?text={{ urlencode('Halo Lowkey Decoration, saya tertarik dengan ' . $package->name . '.') }}"
               target="_blank"
               rel="noopener noreferrer"
               class="lk-btn lk-btn-gold">
                Konsultasi via WhatsApp
            </a>
        </div>

        @if ($addons->isNotEmpty() && $package->type === 'package')
            <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--lk-border);">
                <h3 style="font-size: 17px; margin-bottom: 10px;">Add-On Tersedia</h3>
                @foreach ($addons as $addon)
                    <div style="display: flex; justify-content: space-between; font-size: 13px; padding: 7px 0; border-bottom: 1px dashed #ece3d8;">
                        <span>{{ $addon->name }}</span>
                        <strong style="color: var(--lk-forest);">+ Rp {{ number_format($addon->price, 0, ',', '.') }}</strong>
                    </div>
                @endforeach
            </div>
        @endif
    </aside>
</section>

@if ($relatedPackages->isNotEmpty())
    <section style="margin-top: 48px;">
        <h2 style="font-family: Georgia, serif; color: var(--lk-forest); margin-bottom: 18px;">Pilihan Paket Lainnya</h2>
        <div class="lk-grid-3">
            @foreach ($relatedPackages as $item)
                <article class="lk-card">
                    <div class="lk-card-body">
                        <span class="lk-tag">{{ $item->category->name ?? 'Dekorasi' }}</span>
                        <h3 class="lk-card-title">{{ $item->name }}</h3>
                        <p class="lk-card-desc">{{ Str::limit($item->tagline ?? $item->description, 95) }}</p>
                        <div class="lk-price-row">
                            <strong>Rp {{ number_format($item->price, 0, ',', '.') }}</strong>
                        </div>
                        <div class="lk-card-actions">
                            <a href="{{ route('customer.packages.show', $item->slug) }}" class="lk-btn lk-btn-outline">Detail</a>
                            <a href="{{ route('customer.reservations.create', ['paket' => $item->slug]) }}" class="lk-btn lk-btn-primary">Pesan</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
@endsection
