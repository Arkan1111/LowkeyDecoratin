@extends('customer.layouts.app')

@section('title', 'Ulasan Reservasi #' . $reservation->reservation_code . ' - Lowkey Decoration')

@section('content')
<div style="max-width: 900px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 24px;">
        <a href="{{ route('customer.reservations.show', $reservation) }}" class="lk-btn lk-btn-outline">← Kembali ke Detail Reservasi</a>
    </div>

    <section class="lk-panel" style="margin-bottom: 24px;">
        <span class="lk-eyebrow">ULASAN PELANGGAN</span>
        <h1 style="margin: 0 0 8px 0; font-family: Georgia, serif; color: var(--lk-forest); font-size: 28px;">
            Ulasan untuk #{{ $reservation->reservation_code }}
        </h1>
        <p style="margin: 0; color: var(--lk-muted);">Acara: {{ $reservation->event_date->translatedFormat('l, d F Y') }} di {{ $reservation->venue_name }}</p>
    </section>

    @if ($reviews->isEmpty())
        <div class="lk-panel" style="text-align: center; padding: 60px 20px;">
            <div style="font-size: 48px; margin-bottom: 16px;">📝</div>
            <h2 style="margin: 0 0 8px 0; color: var(--lk-forest);">Belum Ada Ulasan</h2>
            <p style="margin: 0; color: var(--lk-muted);">Ulasan akan tampil di sini setelah disetujui admin.</p>
        </div>
    @else
        <div style="margin-bottom: 24px;">
            {{-- Average Rating Summary --}}
            @php
                $avgRating = $reviews->avg('rating');
                $totalReviews = $reviews->total();
                $ratingCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
                foreach ($reviews as $r) {
                    if (isset($ratingCounts[$r->rating])) {
                        $ratingCounts[$r->rating]++;
                    }
                }
            @endphp

            <div class="lk-panel" style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px; margin-bottom: 24px;">
                <div style="text-align: center; padding: 24px;">
                    <div style="font-size: 64px; font-weight: 700; color: var(--lk-forest); font-family: Georgia, serif; line-height: 1;">
                        {{ number_format($avgRating, 1) }}
                    </div>
                    <div style="font-size: 24px; color: #e6b800; margin: 8px 0;">
                        {{ str_repeat('★', round($avgRating)) }}{{ str_repeat('☆', 5 - round($avgRating)) }}
                    </div>
                    <div style="color: var(--lk-muted); font-size: 14px;">
                        Berdasarkan {{ $totalReviews }} ulasan
                    </div>
                </div>
                <div>
                    @for ($i = 5; $i >= 1; $i--)
                        @php
                            $count = $ratingCounts[$i] ?? 0;
                            $percent = $totalReviews > 0 ? ($count / $totalReviews) * 100 : 0;
                        @endphp
                        <div style="display: flex; align-items: center; gap: 12px; margin: 6px 0; font-size: 13px;">
                            <span style="width: 40px; color: var(--lk-muted);">{{ $i }} ★</span>
                            <div style="flex: 1; height: 8px; background: var(--lk-border); border-radius: 4px; overflow: hidden;">
                                <div style="width: {{ $percent }}%; height: 100%; background: #e6b800; border-radius: 4px; transition: width 0.3s;"></div>
                            </div>
                            <span style="width: 30px; text-align: right; color: var(--lk-muted);">{{ $count }}</span>
                        </div>
                    @endfor
                </div>
            </div>
        </div>

        {{-- Reviews List --}}
        <div class="lk-panel" style="padding: 0;">
            @foreach ($reviews as $review)
                <article style="padding: 24px; border-bottom: 1px solid var(--lk-border);">
                    @if (!$loop->last) @else @endif

                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 12px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--lk-gold-light); color: var(--lk-gold-dark); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 16px;">
                                {{ strtoupper($review->user->name[0]) }}
                            </div>
                            <div>
                                <strong style="font-size: 15px;">{{ $review->user->name }}</strong>
                                <div style="font-size: 12px; color: var(--lk-muted);">{{ $review->created_at->translatedFormat('d M Y') }}</div>
                            </div>
                        </div>
                        <div style="font-size: 18px; color: #e6b800; white-space: nowrap;">
                            {{ $review->star_rating }}
                        </div>
                    </div>

                    @if ($review->comment)
                        <p style="margin: 0 0 12px 0; line-height: 1.7; color: var(--lk-text);">{{ $review->comment }}</p>
                    @endif

                    @if ($review->images && count($review->images) > 0)
                        <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-top: 12px;">
                            @foreach ($review->images as $image)
                                <a href="{{ asset('storage/' . $image) }}" target="_blank" rel="noopener noreferrer" style="width: 100px; height: 100px; border-radius: 8px; overflow: hidden; border: 1px solid var(--lk-border);">
                                    <img src="{{ asset('storage/' . $image) }}" alt="Foto ulasan" style="width: 100%; height: 100%; object-fit: cover;">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </article>
            @endforeach

            {{-- Pagination --}}
            @if ($reviews->hasPages())
                <div style="padding: 16px 24px; display: flex; justify-content: center;">
                    {{ $reviews->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection