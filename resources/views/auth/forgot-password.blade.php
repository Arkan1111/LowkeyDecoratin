<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi - Lowkey Decoration</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <div class="auth-shell">
        {{-- PANEL KIRI: BRAND --}}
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

        {{-- PANEL KANAN: FORM --}}
        <main class="auth-form-panel">
            <div class="auth-form-container">
                <div class="auth-heading">
                    <div>
                        <h2>Lupa Kata Sandi</h2>
                        <span>Masukkan email untuk reset kata sandi</span>
                    </div>
                </div>

                <nav class="auth-tabs" aria-label="Pilihan portal login">
                    <a href="{{ route('password.request') }}" class="auth-tab active" aria-current="page">
                        Klien
                    </a>
                    <a href="{{ route('admin.password.request') }}" class="auth-tab">
                        Admin / Tim
                    </a>
                </nav>

                <div class="auth-notice">
                    <span class="auth-notice-icon" aria-hidden="true">♡</span>
                    <p>Link reset akan dikirim ke email terdaftar. Berlaku 60 menit.</p>
                </div>

                <form action="{{ route('password.email') }}" method="POST" class="auth-form">
                    @csrf

                    <div class="auth-field">
                        <label for="email">Alamat Email</label>
                        <div class="auth-input-wrapper">
                            <img src="{{ Vite::asset('resources/images/emaill.png') }}" alt="" style="width: 15px !important; height: 15px !important; object-fit: contain;">
                            <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="Masukkan email terdaftar" autocomplete="username" maxlength="255" required autofocus>
                        </div>
                        @error('email')
                        <small class="auth-error">{{ $message }}</small>
                        @enderror
                    </div>

                    @if (session('status'))
                    <div class="auth-alert auth-success" role="alert">
                        {{ session('status') }}
                    </div>
                    @endif

                    <button type="submit" class="auth-submit">
                        KIRIM LINK RESET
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