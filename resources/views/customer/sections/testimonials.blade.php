<section class="cd-section" id="testimoni">

    <div class="cd-centered-heading">

        <span class="cd-section-label">
            ULASAN PELANGGAN
        </span>

        <h2>Pengalaman Indah Bersama Lowkey</h2>

        <p>
            Kepercayaan dan kepuasan pelanggan adalah
            prioritas utama dalam setiap acara.
        </p>

    </div>

    <div class="cd-testimonial-grid">

        @if (isset($reviews) && $reviews->isNotEmpty())
            @foreach ($reviews as $review)
                <article class="cd-testimonial-card">

                    <div class="cd-stars">{{ $review->star_rating }}</div>

                    <p>
                        @if ($review->comment)
                            "{{ $review->comment }}"
                        @else
                            "Pelanggan memberikan rating {{ $review->rating }}/5 bintang."
                        @endif
                    </p>

                    <div class="cd-customer">
                        <span>{{ strtoupper(substr($review->user->name, 0, 2)) }}</span>
                        <div>
                            <strong>{{ $review->user->name }}</strong>
                            <small>
                                Acara {{ $review->reservation->details->first()?->package->name ?? 'Dekorasi' }} •
                                {{ $review->reservation->event_date->translatedFormat('F Y') }}
                            </small>
                        </div>
                    </div>

                </article>
            @endforeach
        @else
            {{-- Fallback static testimonials --}}
            <article class="cd-testimonial-card">

                <div class="cd-stars">★★★★★</div>

                <p>
                    "Tim Loki Atelier sangat detail. Kami memilih
                    Paket Silver untuk lamaran di rumah, hasilnya
                    terlihat seperti dekorasi hotel berbintang.
                    Timnya ramah, sangat tanggap, rapi, dan
                    hasilnya sangat memuaskan."
                </p>

                <div class="cd-customer">
                    <span>RA</span>
                    <div>
                        <strong>Rani & Andri</strong>
                        <small>Acara Lamaran • November 2026</small>
                    </div>
                </div>

            </article>

            <article class="cd-testimonial-card">

                <div class="cd-stars">★★★★★</div>

                <p>
                    "Paket Gold benar-benar membuat acara kami
                    terlihat mewah. Bunga Hydrangea dan Casa Blanca
                    fresh import sangat sesuai dengan konsep
                    ballroom kami. Keluarga besar sangat menikmati
                    tata letak dan pencahayaannya."
                </p>

                <div class="cd-customer">
                    <span>DS</span>
                    <div>
                        <strong>Dimas & Sarah</strong>
                        <small>Resepsi Agung • Oktober 2026</small>
                    </div>
                </div>

            </article>
        @endif

    </div>

</section>