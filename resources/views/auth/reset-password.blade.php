<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi - Lowkey Decoration</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <div class="auth-shell">
        <aside class="auth-story-panel">
            <div class="auth-story-overlay">
                <div class="auth-brand">
                    <div class="auth-brand-logo">
                        <img src="{{ Vite::asset('resources/images/lowkey-removebg-preview.png') }}" alt="Lowkey Decoration">
                    </div>
                    <div class="auth-brand-info">
                        <strong>LOWKEY DECORATION</strong>
                        <span>WEDDING ORGANIZER</span>
                    </div>
                </div>
                <div class="auth-story-content">
                    <h1>"Mewujudkan Momen Sakral &amp; Abadi Bersama Sentuhan Kemewahan Estetika."</h1>
                    <p>Koleksi tata panggung, kurasi flora botani, serta instalasi ruang intim yang dirancang eksklusif untuk setiap kisah cinta Anda.</p>
                </div>
            </div>
        </aside>

        <main class="auth-form-panel">
            <div class="auth-form-container">
                <div class="auth-heading">
                    <div>
                        <h2>Atur Ulang Kata Sandi</h2>
                        <span>Masukkan kata sandi baru Anda</span>
                    </div>
                </div>

                <form action="{{ route('password.update', ['token' => $token]) }}" method="POST" class="auth-form">
                    @csrf

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="email">Alamat Email</label>
                        </div>
                        <div class="auth-input-wrapper">
                            <img src="{{ Vite::asset('resources/images/emaill.png') }}" alt="" style="width: 15px !important; height: 15px !important; object-fit: contain;">
                            <input type="email" name="email" id="email" value="{{ old('email', $email) }}" placeholder="Masukkan alamat email Anda" autocomplete="email" required>
                        </div>
                        @error('email')
                        <small class="auth-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="password">Kata Sandi Baru</label>
                        </div>
                        <div class="auth-input-wrapper">
                            <img src="{{ Vite::asset('resources/images/lockk.png') }}" alt="" style="width: 18px !important; height: 18px !important; object-fit: contain;">
                            <input type="password" name="password" id="password" placeholder="Masukkan kata sandi baru (min. 8 karakter)" autocomplete="new-password" required>
                            <button type="button" class="auth-password-toggle" aria-label="Tampilkan kata sandi">
                                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                        <small class="auth-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="password_confirmation">Konfirmasi Kata Sandi</label>
                        </div>
                        <div class="auth-input-wrapper">
                            <img src="{{ Vite::asset('resources/images/lockk.png') }}" alt="" style="width: 18px !important; height: 18px !important; object-fit: contain;">
                            <input type="password" name="password_confirmation" id="password_confirmation" placeholder="Ulangi kata sandi baru" autocomplete="new-password" required>
                            <button type="button" class="auth-password-toggle" aria-label="Tampilkan kata sandi">
                                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>
                        @error('password_confirmation')
                        <small class="auth-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <button type="submit" class="auth-submit">
                        RESET KATA SANDI
                        <span aria-hidden="true"></span>
                    </button>
                </form>

                <div class="auth-register">
                    <a href="{{ route('login') }}" style="color: #c5a880; font-weight: 600; text-decoration: none;">Kembali ke Login</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>