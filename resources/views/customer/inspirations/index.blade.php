@extends('customer.layouts.app')

@section('title', 'Inspiration Board - Lowkey Decoration')

@section('content')
<section class="lk-page-hero">
    <div>
        <span class="lk-eyebrow">INSPIRATION BOARD</span>
        <h1>Galeri Inspirasi Dekorasi</h1>
        <p>Jelajahi referensi tema dekorasi hasil kurasi Lowkey Decoration. Pilih inspirasi favorit Anda untuk langsung dipesan sebagai referensi konsep acara.</p>
    </div>
    <a href="{{ route('customer.reservations.create') }}" class="lk-btn lk-btn-primary">
        Reservasi dengan Konsep Sendiri →
    </a>
</section>

<section class="lk-filter-bar">
    <form action="{{ route('customer.inspirations') }}" method="GET" class="lk-filter-form">
        <input
            type="text"
            name="search"
            class="lk-input"
            value="{{ request('search') }}"
            placeholder="Cari judul tema, tipe venue, atau konsep...">

        <select name="category" class="lk-select">
            <option value="">Semua Kategori Tema</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" {{ request('category') === $category->slug ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="lk-btn lk-btn-gold">Filter Inspirasi</button>

        @if (request()->filled('search') || request()->filled('category'))
            <a href="{{ route('customer.inspirations') }}" class="lk-btn lk-btn-outline">Reset</a>
        @endif
    </form>
</section>

@if ($inspirations->isEmpty())
    <div class="lk-empty-state">
        <h3>Inspirasi Tidak Ditemukan</h3>
        <p>Belum ada data inspirasi dekorasi yang sesuai dengan filter Anda. Coba reset pencarian atau jelajahi katalog paket kami.</p>
        <a href="{{ route('customer.inspirations') }}" class="lk-btn lk-btn-primary">Lihat Semua Inspirasi</a>
    </div>
@else
    <section class="lk-grid-3" aria-label="Galeri Inspirasi">
        @foreach ($inspirations as $item)
            <article class="lk-card">
                <div class="lk-card-media">
                    @if ($item->image_path)
                        <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
                    @else
                        <div class="lk-card-placeholder">{{ $item->title }}</div>
                    @endif
                </div>

                <div class="lk-card-body">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px;">
                        <span class="lk-tag" style="margin-bottom: 0;">{{ $item->category->name ?? 'Inspirasi' }}</span>
                        @if ($item->guest_capacity)
                            <small style="color: var(--lk-muted); font-size: 12px;">{{ $item->guest_capacity }}</small>
                        @endif
                    </div>

                    <h2 class="lk-card-title">{{ $item->title }}</h2>
                    @if ($item->venue_type)
                        <small style="color: var(--lk-gold-dark); font-weight: 600; margin-bottom: 8px; display: block;">
                            {{ $item->venue_type }}
                        </small>
                    @endif

                    <p class="lk-card-desc">
                        {{ Str::limit($item->description ?? 'Inspirasi penataan floral & lighting dari Lowkey Decoration.', 110) }}
                    </p>

                    <div class="lk-card-actions">
                        <a href="{{ route('customer.inspirations.show', $item->slug) }}" class="lk-btn lk-btn-outline">
                            Lihat Detail
                        </a>
                        <a href="{{ route('customer.reservations.create', ['inspirasi' => $item->slug]) }}" class="lk-btn lk-btn-primary">
                            Pesan Konsep Ini
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </section>

    <div style="margin-top: 28px;">
        {{ $inspirations->links() }}
    </div>
@endif
@endsection
