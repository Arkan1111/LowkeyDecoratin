@extends('customer.layouts.app')

@section('title', 'Beri Ulasan - Lowkey Decoration')

@section('content')
<div style="max-width: 700px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 24px;">
        <a href="{{ route('customer.reservations.show', $reservation) }}" class="lk-btn lk-btn-outline">← Kembali ke Detail Reservasi</a>
    </div>

    <section class="lk-panel" style="margin-bottom: 24px;">
        <span class="lk-eyebrow">ULASAN BARU</span>
        <h1 style="margin: 0 0 8px 0; font-family: Georgia, serif; color: var(--lk-forest); font-size: 28px;">
            Beri Ulasan untuk #{{ $reservation->reservation_code }}
        </h1>
        <p style="margin: 0; color: var(--lk-muted);">Acara: {{ $reservation->event_date->translatedFormat('l, d F Y') }} di {{ $reservation->venue_name }}</p>
    </section>

    @if (session('error'))
        <div class="lk-alert lk-alert-error" style="margin-bottom: 24px;">
            {{ session('error') }}
        </div>
    @endif

    <form action="{{ route('reservations.reviews.store', $reservation) }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="lk-panel" style="margin-bottom: 24px;">
            <h2>Rating <small style="font-weight: 400; color: var(--lk-muted); font-size: 13px;">(Wajib)</small></h2>
            <div style="display: flex; gap: 16px; flex-wrap: wrap; margin-top: 12px;">
                @for ($i = 1; $i <= 5; $i++)
                    <label style="cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 6px;">
                        <input type="radio" name="rating" value="{{ $i }}" required style="display: none;"
                            @if (old('rating') == $i) checked @endif>
                        <span style="font-size: 36px; color: var(--lk-border); transition: color 0.2s;"
                            class="star-{{ $i }}">★</span>
                        <span style="font-size: 12px; color: var(--lk-muted); font-weight: 500;">
                            {{ ['Sangat Buruk', 'Buruk', 'Biasa', 'Baik', 'Sangat Baik'][$i - 1] }}
                        </span>
                    </label>
                @endfor
            </div>
            @error('rating')
                <small class="lk-field-error" style="margin-top: 8px; display: block;">{{ $message }}</small>
            @enderror
        </div>

        <div class="lk-panel" style="margin-bottom: 24px;">
            <h2>Komentar <small style="font-weight: 400; color: var(--lk-muted); font-size: 13px;">(Opsional)</small></h2>
            <textarea name="comment" rows="5" class="lk-input"
                placeholder="Bagikan pengalaman Anda dengan Lowkey Decoration... (Maks. 2000 karakter)"
                maxlength="2000">{{ old('comment') }}</textarea>
            <small class="lk-form-hint" style="float: right; margin-top: 4px;">{{ strlen(old('comment') ?? '') }}/2000 karakter</small>
            @error('comment')
                <small class="lk-field-error" style="margin-top: 8px; display: block;">{{ $message }}</small>
            @enderror
        </div>

        <div class="lk-panel" style="margin-bottom: 24px;">
            <h2>Foto Ulasan <small style="font-weight: 400; color: var(--lk-muted); font-size: 13px;">(Opsional, Maks. 5 foto)</small></h2>
            <div class="lk-form-group">
                <input type="file" name="images[]" id="images" class="lk-input" accept="image/*" multiple>
                <small class="lk-form-hint">Format: JPG, PNG. Maks. 5MB per foto.</small>
            </div>
            <div id="imagePreviews" style="display: flex; gap: 12px; flex-wrap: wrap; margin-top: 12px;"></div>
            @error('images.*')
                <small class="lk-field-error" style="margin-top: 8px; display: block;">{{ $message }}</small>
            @enderror
        </div>

        <div class="lk-alert lk-alert-info" style="margin-bottom: 24px; background: #fef3e2; border-color: var(--lk-gold); color: #8c5c00;">
            <strong>Catatan:</strong> Ulasan Anda akan ditampilkan setelah diverifikasi oleh admin Lowkey Decoration.
        </div>

        <button type="submit" class="lk-btn lk-btn-primary" style="width: 100%; padding: 14px 24px; font-size: 15px;">
            Kirim Ulasan
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Star rating interaction
    const stars = document.querySelectorAll('input[name="rating"]');
    stars.forEach((radio, index) => {
        radio.addEventListener('change', function() {
            stars.forEach((r, i) => {
                const starEl = document.querySelector('.star-' + (i + 1));
                if (starEl) {
                    starEl.style.color = i <= index ? '#e6b800' : 'var(--lk-border)';
                }
            });
        });
    });

    // Image preview
    const imageInput = document.getElementById('images');
    const previewContainer = document.getElementById('imagePreviews');

    imageInput.addEventListener('change', function() {
        previewContainer.innerHTML = '';
        const files = Array.from(this.files).slice(0, 5);

        files.forEach((file, index) => {
            if (!file.type.startsWith('image/')) return;

            const reader = new FileReader();
            reader.onload = function(e) {
                const wrapper = document.createElement('div');
                wrapper.style.position = 'relative';
                wrapper.style.width = '100px';
                wrapper.style.height = '100px';
                wrapper.innerHTML = `
                    <img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px; border: 1px solid var(--lk-border);">
                    <button type="button" style="position: absolute; top: -8px; right: -8px; width: 24px; height: 24px; border-radius: 50%; background: #fff; border: 1px solid var(--lk-border); cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 14px; color: #c00;" data-index="${index}">×</button>
                `;
                previewContainer.appendChild(wrapper);

                wrapper.querySelector('button').addEventListener('click', function() {
                    const idx = parseInt(this.dataset.index);
                    removeFile(idx);
                });
            };
            reader.readAsDataURL(file);
        });

        if (this.files.length > 5) {
            alert('Maksimal 5 foto. Foto ke-6 dan seterusnya akan diabaikan.');
        }
    });

    function removeFile(index) {
        const dt = new DataTransfer();
        const files = Array.from(imageInput.files);
        files.splice(index, 1);
        files.forEach(file => dt.items.add(file));
        imageInput.files = dt.files;
        imageInput.dispatchEvent(new Event('change'));
    }
});
</script>
@endpush