@php
    $dbPackages = \Illuminate\Support\Facades\Schema::hasTable('packages')
        ? \App\Models\Package::with('category')
            ->where('is_active', true)
            ->where('type', 'package')
            ->orderBy('price')
            ->take(3)
            ->get()
        : collect();
@endphp

<section class="cd-section" id="paket">

    <div class="cd-centered-heading">

        <span class="cd-section-label">
            INVESTASI TRANSPARAN
        </span>

        <h2>Katalog Paket Dekorasi Pilihan</h2>

        <p>
            Pilihan paket komprehensif mulai dari intimate
            engagement hingga ballroom wedding dengan
            harga tertata transparan tanpa biaya tersembunyi.
        </p>

    </div>

    <div class="cd-package-grid">

        @if ($dbPackages->isNotEmpty())
            @foreach ($dbPackages as $index => $pkg)
                @php
                    $isFeatured = $dbPackages->count() >= 3 ? $index === 1 : $index === 0;
                    $features = is_array($pkg->features) ? $pkg->features : [];
                @endphp
                <article class="cd-package-card {{ $isFeatured ? 'featured' : '' }}">

                    @if ($isFeatured)
                        <span class="cd-popular">PALING POPULER • PILIHAN KLIEN</span>
                    @endif

                    <span class="cd-package-tag">{{ $pkg->tagline ?? ($pkg->category->name ?? 'Paket Dekorasi') }}</span>

                    <h3>{{ $pkg->name }}</h3>

                    <p>
                        {{ $pkg->description ?? 'Paket dekorasi profesional dari tim Lowkey Decoration untuk menyempurnakan momen spesial Anda.' }}
                    </p>

                    <div class="cd-package-price">
                        <small>Rentang investasi</small>
                        <strong>Rp{{ number_format($pkg->price, 0, ',', '.') }}</strong>
                        @if ($pkg->normal_price && $pkg->normal_price > $pkg->price)
                            <span>/dari Rp{{ number_format($pkg->normal_price, 0, ',', '.') }}</span>
                        @endif
                    </div>

                    <ul>
                        @forelse (array_slice($features, 0, 5) as $feature)
                            <li>{{ $feature }}</li>
                        @empty
                            <li>Desain dekorasi tematik sesuai konsep acara</li>
                            <li>Tim instalasi dan pembongkaran profesional</li>
                            <li>Konsultasi konsep gratis sebelum hari H</li>
                        @endforelse
                    </ul>

                    <div style="display: flex; flex-direction: column; gap: 8px; margin-top: auto;">
                        <a href="{{ route('customer.reservations.create', ['paket' => $pkg->slug]) }}"
                           class="cd-package-button {{ $isFeatured ? 'primary' : '' }}">
                            Pilih {{ $pkg->name }}
                        </a>
                        <a href="{{ route('customer.packages.show', $pkg->slug) }}"
                           style="text-align: center; font-size: 13px; color: #85602e; text-decoration: none; font-weight: 600; padding: 4px 0;">
                            Lihat Detail Paket →
                        </a>
                    </div>

                </article>
            @endforeach
        @else
            {{-- FALLBACK DATA DEFAULT JIKA BELUM DI-SEED --}}
            <article class="cd-package-card">
                <span class="cd-package-tag">The Basic Intimate</span>
                <h3>Paket Bronze</h3>
                <p>Ideal untuk akad nikah, lamaran sederhana, atau syukuran keluarga.</p>
                <div class="cd-package-price">
                    <small>Rentang investasi</small>
                    <strong>Rp800.000</strong>
                    <span>/dari Rp1.000.000</span>
                </div>
                <ul>
                    <li>Backdrop minimalis 2.5 x 3 meter</li>
                    <li>2 Unit Lighting Spotlight Warm White</li>
                    <li>Rangkaian bunga standar semi-artificial</li>
                    <li>2 Kursi Pengantin / Layanan dekorasi</li>
                    <li>Karpet serta aksesoris dekorasi</li>
                </ul>
                <a href="{{ route('customer.packages') }}" class="cd-package-button">
                    Lihat Katalog Paket
                </a>
            </article>

            <article class="cd-package-card featured">
                <span class="cd-popular">PALING POPULER • PILIHAN KLIEN</span>
                <span class="cd-package-tag">The Signature Floral</span>
                <h3>Paket Silver</h3>
                <p>Dirancang untuk resepsi menengah, gedung serbaguna, atau lamaran mewah.</p>
                <div class="cd-package-price">
                    <small>Rentang investasi</small>
                    <strong>Rp1.200.000</strong>
                    <span>/dari Rp1.500.000</span>
                </div>
                <ul>
                    <li>Seluruh fasilitas Paket Bronze</li>
                    <li>2 Standing Flower dengan bunga minimalis</li>
                    <li>Lighting gantung hangat & LED</li>
                    <li>Bunga semi-fresh import lebih artistik</li>
                    <li>Meja akad nikah minimalis & kursi tamu</li>
                </ul>
                <a href="{{ route('customer.packages') }}" class="cd-package-button primary">
                    Lihat Katalog Paket
                </a>
            </article>

            <article class="cd-package-card">
                <span class="cd-package-tag">The Luxury Ballroom</span>
                <h3>Paket Gold</h3>
                <p>Kemewahan artistik untuk pesta ballroom akbar dengan konsep premium.</p>
                <div class="cd-package-price">
                    <small>Rentang investasi</small>
                    <strong>Rp2.000.000</strong>
                    <span>/dari Rp2.500.000</span>
                </div>
                <ul>
                    <li>Panggung premium hingga 4 hingga 6 meter</li>
                    <li>Full bunga fresh premium import</li>
                    <li>Backdrop dan sofa wedding eksklusif</li>
                    <li>Lighting ambient dan dekorasi lengkap</li>
                    <li>Full styling sesuai tema acara</li>
                </ul>
                <a href="{{ route('customer.packages') }}" class="cd-package-button">
                    Lihat Katalog Paket
                </a>
            </article>
        @endif

    </div>

    <div style="text-align: center; margin-top: 32px;">
        <a href="{{ route('customer.packages') }}" class="lk-btn lk-btn-outline">
            Jelajahi Semua Paket & Add-On →
        </a>
    </div>

</section>
