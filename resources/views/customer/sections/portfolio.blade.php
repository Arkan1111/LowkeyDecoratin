<section class="cd-section" id="portfolio">

    <div class="cd-section-heading">

        <div>
            <span class="cd-section-label">
                PORTOFOLIO LAYANAN
            </span>

            <h2>Sentuhan Artistik untuk Momen Sakral</h2>
        </div>

        <p>
            Harmonisasi elemen kayu artistik, flora semi-fresh
            & fresh import, serta tata pencahayaan hangat
            berstandar arsitektural.
        </p>

    </div>

    {{-- AMBIL DATA DARI DATABASE (HANYA YANG DIPUBLIKASIKAN) --}}
    @php
        $portfolioItems = \Illuminate\Support\Facades\Schema::hasTable('inspirations')
            ? \App\Models\Inspiration::with('category')
                ->where('is_featured', true)
                ->latest()
                ->take(6)
                ->get()
            : collect();
    @endphp

    <div class="cd-portfolio-grid">
        @forelse ($portfolioItems as $item)
        <article class="cd-portfolio-card">

            <div class="cd-card-top">
                <span>{{ $item->venue_type ?? $item->category->name ?? 'Dekorasi' }}</span>
                <small>{{ $item->guest_capacity ?? 'Kapasitas disesuaikan' }}</small>
            </div>

            <h3>
                <a href="{{ route('customer.inspirations.show', $item->slug) }}" style="color: inherit; text-decoration: none;">
                    {{ $item->title }}
                </a>
            </h3>

            <p>
                {{ Str::limit($item->description ?? 'Dokumentasi dekorasi dari Lowkey Decoration.', 120) }}
            </p>

            <a href="{{ route('customer.inspirations.show', $item->slug) }}" style="display: block;">
                <img
                    src="{{ asset('storage/' . $item->image_path) }}"
                    alt="{{ $item->title }}"
                    loading="lazy">
            </a>

        </article>
        @empty
        <div style="grid-column: 1/-1; text-align: center; padding: 40px; color: #888;">
            <p>Belum ada portofolio yang dipublikasikan.</p>
        </div>
        @endforelse
    </div>

    <div style="text-align: center; margin-top: 28px;">
        <a href="{{ route('customer.inspirations') }}" class="lk-btn lk-btn-outline">
            Buka Inspiration Board Lengkap →
        </a>
    </div>

</section>
