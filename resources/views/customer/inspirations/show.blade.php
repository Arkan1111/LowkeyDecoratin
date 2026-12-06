@extends('customer.layouts.app')

@section('title', $inspiration->title . ' - Inspiration Board')

@section('content')
<div style="margin-bottom: 18px;">
    <a href="{{ route('customer.inspirations') }}" class="lk-btn lk-btn-outline">← Kembali ke Inspiration Board</a>
</div>

<section class="lk-detail-grid">
    <div class="lk-panel">
        <div class="lk-gallery-main" style="height: 440px;">
            @if ($inspiration->image_path)
                <img src="{{ asset('storage/' . $inspiration->image_path) }}" alt="{{ $inspiration->title }}">
            @else
                <div class="lk-card-placeholder" style="font-size: 28px;">{{ $inspiration->title }}</div>
            @endif
        </div>
    </div>

    <aside class="lk-panel">
        <span class="lk-tag">{{ $inspiration->category->name ?? 'Inspirasi Dekorasi' }}</span>
        <h1 style="margin: 0 0 12px; font-family: Georgia, serif; color: var(--lk-forest); font-size: 30px;">
            {{ $inspiration->title }}
        </h1>

        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-bottom: 18px;">
            <div style="background: #fbf8f4; border: 1px solid var(--lk-border); border-radius: 10px; padding: 12px;">
                <small style="display: block; color: var(--lk-muted); font-size: 11px;">TIPE VENUE</small>
                <strong>{{ $inspiration->venue_type ?? 'Indoor / Outdoor' }}</strong>
            </div>
            <div style="background: #fbf8f4; border: 1px solid var(--lk-border); border-radius: 10px; padding: 12px;">
                <small style="display: block; color: var(--lk-muted); font-size: 11px;">KAPASITAS TAMU</small>
                <strong>{{ $inspiration->guest_capacity ?? 'Fleksibel' }}</strong>
            </div>
        </div>

        <p style="color: var(--lk-muted); font-size: 14.5px; line-height: 1.75; margin-bottom: 22px;">
            {{ $inspiration->description ?? 'Komposisi dekorasi artistik dengan harmoni warna hangat, bunga terkurasi, dan tata cahaya lembut untuk menciptakan suasana sakral.' }}
        </p>

        @if ($inspiration->package)
            <div style="background: var(--lk-forest-soft); border: 1px solid #bfd7c7; border-radius: 12px; padding: 14px 16px; margin-bottom: 20px;">
                <small style="display: block; color: var(--lk-forest); font-weight: 700; font-size: 11px;">PAKET REKOMENDASI</small>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 4px;">
                    <strong style="color: var(--lk-forest); font-size: 16px;">{{ $inspiration->package->name }}</strong>
                    <strong style="color: var(--lk-forest);">Rp {{ number_format($inspiration->package->price, 0, ',', '.') }}</strong>
                </div>
            </div>
        @endif

        <div style="display: flex; flex-direction: column; gap: 10px;">
            <a href="{{ route('customer.reservations.create', ['inspirasi' => $inspiration->slug]) }}" class="lk-btn lk-btn-primary">
                Pesan dari Inspirasi Ini →
            </a>

            @if ($inspiration->package && $inspiration->package->is_active)
                <a href="{{ route('customer.packages.show', $inspiration->package->slug) }}" class="lk-btn lk-btn-outline">
                    Lihat Detail {{ $inspiration->package->name }}
                </a>
            @endif
        </div>
    </aside>
</section>

@if ($relatedInspirations->isNotEmpty())
    <section style="margin-top: 48px;">
        <h2 style="font-family: Georgia, serif; color: var(--lk-forest); margin-bottom: 18px;">Inspirasi Serupa</h2>
        <div class="lk-grid-3">
            @foreach ($relatedInspirations as $rel)
                <article class="lk-card">
                    <div class="lk-card-media">
                        @if ($rel->image_path)
                            <img src="{{ asset('storage/' . $rel->image_path) }}" alt="{{ $rel->title }}" loading="lazy">
                        @else
                            <div class="lk-card-placeholder">{{ $rel->title }}</div>
                        @endif
                    </div>
                    <div class="lk-card-body">
                        <span class="lk-tag">{{ $rel->category->name ?? 'Inspirasi' }}</span>
                        <h3 class="lk-card-title">{{ $rel->title }}</h3>
                        <div class="lk-card-actions">
                            <a href="{{ route('customer.inspirations.show', $rel->slug) }}" class="lk-btn lk-btn-outline">Detail</a>
                            <a href="{{ route('customer.reservations.create', ['inspirasi' => $rel->slug]) }}" class="lk-btn lk-btn-primary">Pesan Konsep</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
@endsection
