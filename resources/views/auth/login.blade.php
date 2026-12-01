<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk · {{ setting('nama_koperasi') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=5">
    @include('partials.favicon')
</head>
<body class="auth">
<div class="card">
    <div class="brand">@include('partials.logo')<span>{{ setting('nama_koperasi') }}<small>Simpan Pinjam Warga Perumahan</small></span></div>
    @include('partials.flash')
    <form method="post" action="{{ url('/login') }}" class="stack">
        @csrf
        <div class="field">
            <label for="username" id="lbl-user">No. HP</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" inputmode="tel" placeholder="08xxxxxxxxxx" required autofocus>

        </div>
        <div class="field">
            <label for="password" id="lbl-pass">PIN</label>
            <input type="password" id="password" name="password" autocomplete="current-password" placeholder="6 angka" inputmode="numeric" required>
        </div>
        <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
        <button class="btn primary" type="submit">Masuk</button>
        <small>Lupa PIN? Hubungi pengurus koperasi untuk reset PIN.</small>
        @if (setting('pendaftaran_online'))<small>Belum jadi anggota? <a href="{{ route('daftar.create') }}">Daftar online</a></small>@endif
        <small><a href="#" id="mode-pengurus">Masuk sebagai pengurus (username &amp; password) →</a></small>
    </form>
</div>
<script nonce="{{ csp_nonce() }}">
(function () {
    var a = document.getElementById('mode-pengurus'), u = document.getElementById('username'), p = document.getElementById('password'), pengurus = false;
    a.addEventListener('click', function (e) {
        e.preventDefault(); pengurus = !pengurus;
        document.getElementById('lbl-user').textContent = pengurus ? 'Username' : 'No. HP';
        document.getElementById('lbl-pass').textContent = pengurus ? 'Password' : 'PIN';
        u.inputMode = pengurus ? 'text' : 'tel'; u.placeholder = pengurus ? 'username pengurus' : '08xxxxxxxxxx';
        p.inputMode = pengurus ? 'text' : 'numeric'; p.placeholder = pengurus ? '' : '6 angka';
        a.innerHTML = pengurus ? '← Masuk sebagai anggota (No. HP &amp; PIN)' : 'Masuk sebagai pengurus (username &amp; password) →';
        u.focus();
    });
})();
</script>
</body>
</html>
