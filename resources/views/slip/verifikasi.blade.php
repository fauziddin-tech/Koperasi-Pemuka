<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Slip · {{ setting('nama_koperasi') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=5">
    @include('partials.favicon')
</head>
<body class="auth">
<div class="card" style="max-width:440px;text-align:center">
    <div class="brand" style="justify-content:center">@include('partials.logo')<span style="text-align:left">{{ setting('nama_koperasi') }}<small>Verifikasi Slip Transaksi</small></span></div>
    @if (! $d)
        <div style="color:var(--warn);line-height:1"><x-icon name="alert" size="48" /></div>
        <h2 style="margin:8px 0">Slip tidak dikenali</h2>
        <p class="muted">Kode slip tidak valid atau transaksinya sudah dibatalkan. Hubungi pengurus koperasi.</p>
    @else
        <div style="color:var(--brand);line-height:1"><x-icon name="check-circle" size="48" /></div>
        <h2 style="margin:8px 0;color:var(--brand)">Slip asli &amp; tercatat</h2>
        <dl class="kv" style="text-align:left;margin-top:14px">
            <dt>Jenis</dt><dd>{{ ucwords(strtolower($d['judul'])) }}</dd>
            <dt>No. slip</dt><dd>{{ $d['nomor'] }}</dd>
            <dt>Tanggal</dt><dd>{{ tgl($d['tanggal'], 'd F Y') }}</dd>
            <dt>Anggota</dt><dd>{{ $d['member']->nama }} ({{ $d['member']->no_anggota }})</dd>
            <dt>Jumlah</dt><dd><strong>{{ rp($d['total']) }}</strong></dd>
        </dl>
    @endif
</div>
</body>
</html>
