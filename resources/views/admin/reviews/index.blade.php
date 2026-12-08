@extends('admin.layouts.app')

@section('title', 'Kelola Ulasan - Lowkey Decoration')

@section('content')
<div class="admin-container">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 24px;">
        <div>
            <span class="admin-eyebrow">KELOLA ULASAN</span>
            <h1 style="margin: 4px 0 0 0; font-family: Georgia, serif; color: var(--lk-forest); font-size: 30px;">
                Ulasan Pelanggan
            </h1>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
        <div class="admin-stat-card">
            <div class="admin-stat-label">Menunggu Verifikasi</div>
            <div class="admin-stat-value" style="color: #e6b800;">{{ \App\Models\Review::pending()->count() }}</div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-label">Disetujui</div>
            <div class="admin-stat-value" style="color: #176639;">{{ \App\Models\Review::approved()->count() }}</div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-label">Total</div>
            <div class="admin-stat-value">{{ \App\Models\Review::count() }}</div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-label">Rata-rata Rating</div>
            <div class="admin-stat-value" style="color: var(--lk-forest);">{{ number_format(\App\Models\Review::approved()->avg('rating') ?? 0, 1) }}</div>
        </div>
    </div>

    {{-- Search/Filter --}}
    <div class="admin-panel" style="margin-bottom: 24px; padding: 16px 24px;">
        <form method="GET" style="display: flex; gap: 16px; flex-wrap: wrap; align-items: end;">
            <div style="flex: 1; min-width: 250px;">
                <label class="admin-label">Cari</label>
                <input type="text" name="search" class="admin-input" value="{{ request('search') }}" placeholder="Nama pelanggan, email, atau kode reservasi...">
            </div>
            <button type="submit" class="admin-btn admin-btn-primary" style="white-space: nowrap;">Filter</button>
            @if (request('search'))
                <a href="{{ route('admin.reviews.index') }}" class="admin-btn admin-btn-outline">Reset</a>
            @endif
        </form>
    </div>

    {{-- Reviews Table --}}
    <div class="admin-panel">
        @if ($reviews->isEmpty())
            <div style="text-align: center; padding: 60px 20px; color: var(--lk-muted);">
                <div style="font-size: 48px; margin-bottom: 16px;">📝</div>
                <h3 style="margin: 0 0 8px 0; color: var(--lk-forest);">Tidak Ada Ulasan</h3>
                <p style="margin: 0;">Belum ada ulasan yang menunggu verifikasi.</p>
            </div>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>Reservasi</th>
                            <th>Rating</th>
                            <th>Komentar</th>
                            <th>Foto</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reviews as $review)
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--lk-gold-light); color: var(--lk-gold-dark); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px;">
                                            {{ strtoupper($review->user->name[0]) }}
                                        </div>
                                        <div>
                                            <strong>{{ $review->user->name }}</strong>
                                            <div style="font-size: 12px; color: var(--lk-muted);">{{ $review->user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong>#{{ $review->reservation->reservation_code }}</strong>
                                    <div style="font-size: 12px; color: var(--lk-muted);">{{ $review->reservation->event_date->translatedFormat('d M Y') }}</div>
                                    <div style="font-size: 12px; color: var(--lk-muted);">{{ $review->reservation->venue_name }}</div>
                                </td>
                                <td>
                                    <div style="font-size: 18px; color: #e6b800;">{{ $review->star_rating }}</div>
                                    <small style="color: var(--lk-muted);">{{ $review->rating }}/5</small>
                                </td>
                                <td style="max-width: 300px;">
                                    @if ($review->comment)
                                        <p style="margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">{{ $review->comment }}</p>
                                    @else
                                        <span style="color: var(--lk-muted); font-style: italic;">Tidak ada komentar</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($review->images && count($review->images) > 0)
                                        <div style="display: flex; gap: 4px;">
                                            @foreach (array_slice($review->images, 0, 3) as $image)
                                                <a href="{{ asset('storage/' . $image) }}" target="_blank" rel="noopener noreferrer" style="width: 40px; height: 40px; border-radius: 6px; overflow: hidden; border: 1px solid var(--lk-border);">
                                                    <img src="{{ asset('storage/' . $image) }}" alt="Foto ulasan" style="width: 100%; height: 100%; object-fit: cover;">
                                                </a>
                                            @endforeach
                                            @if (count($review->images) > 3)
                                                <span style="width: 40px; height: 40px; border-radius: 6px; background: var(--lk-border); display: flex; align-items: center; justify-content: center; font-size: 11px; color: var(--lk-muted);">+{{ count($review->images) - 3 }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span style="color: var(--lk-muted); font-size: 13px;">-</span>
                                    @endif
                                </td>
                                <td style="white-space: nowrap; color: var(--lk-muted); font-size: 13px;">
                                    {{ $review->created_at->translatedFormat('d M Y H:i') }}
                                </td>
                                <td>
                                    <div style="display: flex; gap: 8px;">
                                        <form action="{{ route('admin.reviews.approve', $review) }}" method="POST" style="margin: 0;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm" title="Setujui">
                                                ✓ Setujui
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.reviews.reject', $review) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Yakin ingin menolak dan menghapus ulasan ini? Foto ulasan juga akan dihapus.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm" title="Tolak & Hapus">
                                                ✗ Tolak
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($reviews->hasPages())
                <div style="padding: 16px 24px; display: flex; justify-content: center;">
                    {{ $reviews->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection