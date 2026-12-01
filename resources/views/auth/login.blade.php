<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk · {{ setting('nama_koperasi') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🤝</text></svg>">
</head>
<body class="auth">
<div class="card">
    <div class="brand"><span class="logo">🤝</span><span>{{ setting('nama_koperasi') }}<small>Simpan Pinjam Warga Perumahan</small></span></div>
    @include('partials.flash')
    <form method="post" action="{{ url('/login') }}" class="stack">
        @csrf
        <div class="field">
            <label for="username">Username / No. Anggota</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" required autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
        </div>
        <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
        <button class="btn primary" type="submit">Masuk</button>
        <small>Lupa password? Hubungi pengurus koperasi untuk reset.</small>
    </form>
</div>
</body>
</html>
