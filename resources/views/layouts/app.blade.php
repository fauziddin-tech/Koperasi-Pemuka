<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Beranda') · {{ setting('nama_koperasi') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=4">
    @include('partials.favicon')
</head>
<body>
@php($u = auth()->user())
<div class="app">
    <aside class="side" id="side">
        <div class="brand">@include('partials.logo')<span>{{ setting('nama_koperasi') }}<small>Simpan Pinjam Warga</small></span></div>
        <nav class="nav">
            @if ($u->isPengurus())
                <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])>Beranda</a>
                <a href="{{ route('admin.members.index') }}" @class(['on' => request()->routeIs('admin.members.*')])>Anggota</a>
                @php($dfMenunggu = \App\Models\Registration::where('status', 'menunggu')->count())
                <a href="{{ route('admin.registrations.index') }}" @class(['on' => request()->routeIs('admin.registrations.*')])>Pendaftaran Online @if ($dfMenunggu)<span class="badge warn" style="margin-left:4px">{{ $dfMenunggu }}</span>@endif</a>
                <div class="sep">Transaksi</div>
                <a href="{{ route('admin.savings.index') }}" @class(['on' => request()->routeIs('admin.savings.index', 'admin.savings.create')])>Simpanan</a>
                <a href="{{ route('admin.savings.massal') }}" @class(['on' => request()->routeIs('admin.savings.massal')])>Setor Wajib Massal</a>
                <a href="{{ route('admin.loans.index') }}" @class(['on' => request()->routeIs('admin.loans.index', 'admin.loans.create', 'admin.loans.show')])>Pinjaman</a>
                @php($tfMenunggu = \App\Models\PaymentConfirmation::where('status', 'menunggu')->count())
                <a href="{{ route('admin.transfers.index') }}" @class(['on' => request()->routeIs('admin.transfers.*')])>Konfirmasi Transfer @if ($tfMenunggu)<span class="badge warn" style="margin-left:4px">{{ $tfMenunggu }}</span>@endif</a>
                <a href="{{ route('admin.loans.tagihan') }}" @class(['on' => request()->routeIs('admin.loans.tagihan')])>Tagihan &amp; Pengingat</a>
                <a href="{{ route('admin.assets.index') }}" @class(['on' => request()->routeIs('admin.assets.*')])>Inventaris</a>
                <a href="{{ route('admin.kas.index') }}" @class(['on' => request()->routeIs('admin.kas.*')])>Kas &amp; Bank</a>
                <a href="{{ route('admin.cash.index') }}" @class(['on' => request()->routeIs('admin.cash.*')])>Kas Umum</a>
                <div class="sep">Laporan</div>
                <a href="{{ route('admin.reports.bulanan') }}" @class(['on' => request()->routeIs('admin.reports.bulanan')])>Laporan Bulanan</a>
                <a href="{{ route('admin.reports.rat') }}" @class(['on' => request()->routeIs('admin.reports.rat')])>Laporan RAT</a>
                <a href="{{ route('admin.reports.saldo') }}" @class(['on' => request()->routeIs('admin.reports.saldo')])>Saldo Anggota</a>
                <a href="{{ route('admin.shu.index') }}" @class(['on' => request()->routeIs('admin.shu.*')])>SHU</a>
                @if ($u->isAdmin())
                    <div class="sep">Admin</div>
                    <a href="{{ route('admin.settings.edit') }}" @class(['on' => request()->routeIs('admin.settings.*')])>Pengaturan</a>
                    <a href="{{ route('admin.wa.index') }}" @class(['on' => request()->routeIs('admin.wa.*')])>WhatsApp Otomatis</a>
                    <a href="{{ route('admin.users.index') }}" @class(['on' => request()->routeIs('admin.users.*')])>Akun Pengurus</a>
                    <a href="{{ route('admin.logs') }}" @class(['on' => request()->routeIs('admin.logs')])>Log Aktivitas</a>
                @endif
            @else
                <a href="{{ route('anggota.dashboard') }}" @class(['on' => request()->routeIs('anggota.dashboard')])>Beranda</a>
                <a href="{{ route('anggota.simpanan') }}" @class(['on' => request()->routeIs('anggota.simpanan')])>Simpanan Saya</a>
                <a href="{{ route('anggota.pinjaman') }}" @class(['on' => request()->routeIs('anggota.pinjaman', 'anggota.pinjaman.show')])>Pinjaman Saya</a>
                <a href="{{ route('anggota.pinjaman.ajukan') }}" @class(['on' => request()->routeIs('anggota.pinjaman.ajukan')])>Ajukan Pinjaman</a>
                <a href="{{ route('anggota.shu') }}" @class(['on' => request()->routeIs('anggota.shu')])>SHU Saya</a>
                <a href="{{ route('anggota.kartu') }}" @class(['on' => request()->routeIs('anggota.kartu')])>Kartu Anggota</a>
            @endif
            <div class="sep">Akun</div>
            <a href="{{ route('password.edit') }}" @class(['on' => request()->routeIs('password.edit')])>{{ $u->role === 'anggota' ? 'Ganti PIN' : 'Ganti Password' }}</a>
        </nav>
    </aside>
    <div class="main">
        <header class="top">
            <button class="menu-btn" type="button" onclick="document.getElementById('side').classList.toggle('open')" aria-label="Menu">☰</button>
            <span class="who">{{ $u->name }} · {{ $u->roleLabel() }}</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn sm">Keluar</button></form>
        </header>
        <main class="content">
            <div class="print-only"><strong>{{ setting('nama_koperasi') }}</strong><br><small>{{ setting('alamat_koperasi') }}</small><hr></div>
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
<script>
// Format input uang otomatis: 1500000 -> 1.500.000
document.querySelectorAll('input[data-rupiah]').forEach(function (el) {
    var fmt = function () { var d = el.value.replace(/\D/g, ''); el.value = d ? Number(d).toLocaleString('id-ID') : ''; };
    el.addEventListener('input', fmt); fmt();
});
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
});
document.addEventListener('click', function (e) {
    var s = document.getElementById('side');
    if (s.classList.contains('open') && !s.contains(e.target) && !e.target.closest('.menu-btn')) s.classList.remove('open');
});
</script>
@stack('scripts')
</body>
</html>
