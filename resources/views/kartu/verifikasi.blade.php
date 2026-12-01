<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Kartu Anggota · {{ setting('nama_koperasi') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=5">
    @include('partials.favicon')
</head>
<body class="auth">
<div class="card" style="max-width:420px;text-align:center">
    <div class="brand" style="justify-content:center">@include('partials.logo')<span style="text-align:left">{{ setting('nama_koperasi') }}<small>Verifikasi Kartu Anggota</small></span></div>
    @if (! $member)
        <div style="color:var(--warn);line-height:1"><x-icon name="alert" size="48" /></div>
        <h2 style="margin:8px 0">Kartu tidak dikenali</h2>
        <p class="muted">Kode pada kartu tidak valid. Kartu ini mungkin palsu atau rusak. Hubungi pengurus koperasi.</p>
    @elseif ($member->status === 'aktif')
        <div style="color:var(--brand);line-height:1"><x-icon name="check-circle" size="48" /></div>
        <h2 style="margin:8px 0;color:var(--brand)">Anggota Aktif</h2>
    @else
        <div style="color:var(--danger);line-height:1"><x-icon name="ban" size="48" /></div>
        <h2 style="margin:8px 0;color:var(--danger)">Tidak Aktif</h2>
        <p class="muted">Pemegang kartu ini sudah tidak tercatat sebagai anggota{{ $member->tanggal_keluar ? ' sejak '.tgl($member->tanggal_keluar, 'd F Y') : '' }}.</p>
    @endif
    @if ($member)
        @if ($member->hasFoto())
            <img src="{{ route('kartu.verifikasi.foto', request()->route('kode')) }}" alt="Foto anggota" style="width:120px;height:160px;object-fit:cover;border-radius:12px;border:1px solid var(--line);margin-top:10px">
        @endif
        <dl class="kv" style="text-align:left;margin-top:14px">
            <dt>Nama</dt><dd><strong>{{ $member->nama }}</strong></dd>
            <dt>No. Anggota</dt><dd>{{ $member->no_anggota }}</dd>
            <dt>Rumah</dt><dd>{{ $member->rumah() }}</dd>
            <dt>Anggota sejak</dt><dd>{{ tgl($member->tanggal_masuk, 'd F Y') }}</dd>
        </dl>
    @endif
    <p class="muted" style="margin-top:16px;font-size:12px">Diperiksa {{ now()->translatedFormat('d F Y H:i') }}</p>
</div>
</body>
</html>
