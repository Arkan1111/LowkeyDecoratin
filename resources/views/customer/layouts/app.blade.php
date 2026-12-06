<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Lowkey Decoration - Wedding & Event Decorator')</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body class="lk-customer-body">

    {{-- NAVBAR --}}
    @include('customer.layouts.navbar')

    <main class="lk-main">
        @if (session('success'))
            <div class="lk-alert lk-alert-success" role="alert">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="lk-alert lk-alert-error" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="lk-alert lk-alert-error" role="alert">
                <strong>Mohon periksa kembali data yang Anda masukkan:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- FOOTER --}}
    @include('customer.layouts.footer')

    @stack('scripts')

</body>

</html>
