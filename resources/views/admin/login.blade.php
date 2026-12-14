<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin - Kolam Pemancingan Bima</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Nunito+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>

<body>
    <div class="login-page">
        <div class="login-box">
            <h1>Masuk Admin</h1>
            <p>Kelola reservasi Kolam Pemancingan Bima.</p>

            @if ($errors->any())
                <div class="alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <label>
                    Email
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    @error('email')<span class="err">{{ $message }}</span>@enderror
                </label>

                <label>
                    Password
                    <input type="password" name="password" autocomplete="current-password" required>
                    @error('password')<span class="err">{{ $message }}</span>@enderror
                </label>

                <label style="display:flex;grid-template-columns:auto 1fr;align-items:center;gap:8px;font-weight:400">
                    <input type="checkbox" name="remember" value="1" style="width:auto">
                    Ingat saya
                </label>

                <button class="btn" type="submit">Masuk</button>
            </form>

            <p style="margin-top:18px;font-size:.85rem">
                <a href="{{ route('home') }}">Kembali ke halaman utama</a>
            </p>
        </div>
    </div>
</body>

</html>
