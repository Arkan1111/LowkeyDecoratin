<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Loki Decoration - Wedding Organizer</title>

    @vite([
    'resources/css/app.css',
    'resources/js/app.js'
    ])
</head>

<body>

    {{-- NAVBAR --}}
    @include('customer.layouts.navbar')

    <main class="cd-page">

        @if (session('success'))
            <div class="lk-alert lk-alert-success" style="max-width: 1320px; margin: 16px auto 0; width: calc(100% - 40px);" role="alert">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="lk-alert lk-alert-error" style="max-width: 1320px; margin: 16px auto 0; width: calc(100% - 40px);" role="alert">
                {{ session('error') }}
            </div>
        @endif

        {{-- 1. HERO --}}
        @include('customer.sections.hero')

        {{-- 2. PORTFOLIO LAYANAN --}}
        @include('customer.sections.portfolio')

        {{-- 3. KEUNGGULAN --}}
        @include('customer.sections.benefits')

        {{-- 4. PAKET DEKORASI --}}
        @include('customer.sections.packages')

        {{-- 5. DOKUMENTASI --}}
        @include('customer.sections.gallery')

        {{-- 6. TESTIMONI --}}
        @include('customer.sections.testimonials')

    </main>

    {{-- FOOTER --}}
    @include('customer.layouts.footer')

</body>

</html>