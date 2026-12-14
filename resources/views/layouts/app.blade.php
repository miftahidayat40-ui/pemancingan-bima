<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('pemancingan.nama'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Nunito+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body>
    <nav>
        <div class="wrap">
            <a class="brand" href="{{ route('home') }}">{{ config('pemancingan.nama') }}</a>
            <div class="nav-links">
                <a href="#harga">Harga</a>
                <a href="#jadwal">Jam buka</a>
                <a href="#fasilitas">Fasilitas</a>
                <a href="{{ route('lapak.index') }}">40 Lapak</a>
                <a href="{{ route('galatama.index') }}">Live Galatama</a>
                <a href="#reservasi">Reservasi</a>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    <footer>
        &copy; {{ now()->year }} {{ config('pemancingan.nama') }}
        &middot;
        <a href="{{ config('pemancingan.maps_url') }}" target="_blank" rel="noopener">Google Maps</a>
    </footer>

    @stack('scripts')
</body>

</html>
