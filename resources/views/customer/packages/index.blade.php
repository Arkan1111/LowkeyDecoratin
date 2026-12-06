@extends('customer.layouts.app')

@section('title', 'Katalog Paket Dekorasi - Lowkey Decoration')

@section('content')
<section class="lk-page-hero">
    <div>
        <span class="lk-eyebrow">KATALOG LAYANAN DEKORASI</span>
        <h1>Paket &amp; Add-On Dekorasi</h1>
        <p>Temukan pilihan paket dekorasi pernikahan, lamaran, dan acara spesial lengkap dengan rincian fasilitas, transparansi harga, dan layanan tambahan.</p>
    </div>
    <a href="{{ route('customer.reservations.create') }}" class="lk-btn lk-btn-primary">
        Buat Reservasi Sekarang →
    </a>
</section>

<section class="lk-filter-bar">
    <form action="{{ route('customer.packages') }}" method="GET" class="lk-filter-form">
        <input
            type="text"
            name="search"
            class="lk-input"
            value="{{ request('search') }}"
            placeholder="Cari nama paket, konsep, atau fasilitas...">

        <select name="category" class="lk-select">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" {{ request('category') === $category->slug ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="lk-btn lk-btn-gold">Cari Paket</button>

        @if (request()->filled('search') || request()->filled('category'))
            <a href="{{ route('customer.packages') }}" class="lk-btn lk-btn-outline">Reset</a>
        @endif
    </form>
</section>

@if ($packages->isEmpty())
    <div class="lk-empty-state">
        <h3>Paket Dekorasi Tidak Ditemukan</h3>
        <p>Belum ada paket aktif yang sesuai dengan kata kunci atau kategori yang dipilih. Coba reset filter atau hubungi tim kami untuk paket custom.</p>
        <a href="{{ route('customer.packages') }}" class="lk-btn lk-btn-primary">Tampilkan Semua Paket</a>
    </div>
@else
    <section class="lk-grid-3" aria-label="Daftar Paket Dekorasi">
        @foreach ($packages as $package)
            @php
                $coverImage = $package->images->firstWhere('is_primary', true) ?? $package->images->first();
                $features = is_array($package->features) ? $package->features : [];
            @endphp
            <article class="lk-card">
                <div class="lk-card-media">
                    @if ($coverImage)
                        <img src="{{ asset('storage/' . $coverImage->image_path) }}" alt="{{ $package->name }}" loading="lazy">
                    @else
                        <div class="lk-card-placeholder">{{ $package->name }}</div>
                    @endif
                </div>

                <div class="lk-card-body">
                    <span class="lk-tag">{{ $package->category->name ?? 'Dekorasi' }}</span>
                    <h2 class="lk-card-title">{{ $package->name }}</h2>
                    <p class="lk-card-desc">
                        {{ Str::limit($package->tagline ?? $package->description ?? 'Paket dekorasi elegan untuk momen spesial Anda.', 110) }}
                    </p>

                    <div class="lk-price-row">
                        <strong>Rp {{ number_format($package->price, 0, ',', '.') }}</strong>
                        @if ($package->normal_price && $package->normal_price > $package->price)
                            <span>Rp {{ number_format($package->normal_price, 0, ',', '.') }}</span>
                        @endif
                    </div>

                    @if (!empty($features))
                        <ul class="lk-feature-list">
                            @foreach (array_slice($features, 0, 4) as $feature)
                                <li>{{ $feature }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="lk-card-actions">
                        <a href="{{ route('customer.packages.show', $package->slug) }}" class="lk-btn lk-btn-outline">
                            Detail Paket
                        </a>
                        <a href="{{ route('customer.reservations.create', ['paket' => $package->slug]) }}" class="lk-btn lk-btn-primary">
                            Pesan Paket
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </section>
@endif

@if ($addons->isNotEmpty())
    <section style="margin-top: 48px;">
        <div style="margin-bottom: 18px;">
            <span class="lk-eyebrow">LAYANAN TAMBAHAN</span>
            <h2 style="margin: 0; font-family: Georgia, serif; color: var(--lk-forest); font-size: 26px;">
                Add-On Dekorasi Pendukung
            </h2>
        </div>

        <div class="lk-grid-3">
            @foreach ($addons as $addon)
                <article class="lk-card">
                    <div class="lk-card-body">
                        <span class="lk-tag">{{ $addon->category->name ?? 'Add-On' }}</span>
                        <h3 class="lk-card-title" style="font-size: 19px;">{{ $addon->name }}</h3>
                        <p class="lk-card-desc">
                            {{ $addon->description ?? 'Elemen dekorasi tambahan untuk melengkapi konsep acara Anda.' }}
                        </p>
                        <div class="lk-price-row" style="margin-bottom: 10px;">
                            <strong style="font-size: 19px;">+ Rp {{ number_format($addon->price, 0, ',', '.') }}</strong>
                        </div>
                        <div class="lk-card-actions">
                            <a href="{{ route('customer.packages.show', $addon->slug) }}" class="lk-btn lk-btn-outline">
                                Lihat Detail
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
@endsection
