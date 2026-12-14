<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Kolam Pemancingan Bima')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Nunito+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>

<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="topbar-brand">
                <a href="{{ route('admin.dashboard') }}">Kolam Pemancingan Bima <span>Admin</span></a>
                <nav class="topbar-nav">
                    <a href="{{ route('admin.dashboard') }}">Reservasi</a>
                    <a href="{{ route('admin.galatama.index') }}">Galatama</a>
                    <a href="{{ route('admin.jackpot.index') }}">Jackpot</a>
                    <a href="{{ route('admin.lapak.index') }}">40 Lapak</a>
                    <a href="{{ route('admin.laporan.index') }}">Laporan</a>
                </nav>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Keluar</button>
            </form>
        </div>
    </header>

    <main class="admin-main">
        @if (session('sukses'))
            <div class="alert" role="status">{{ session('sukses') }}</div>
        @endif

        @yield('admin-content')
    </main>
</body>

</html>
