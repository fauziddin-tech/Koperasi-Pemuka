{{-- Navigasi halaman publik. $anchor: prefix URL untuk tautan bagian beranda --}}
<header class="nav">
    <div class="wrap">
        <a class="brand" href="{{ url('/') }}">
            @if ($logo = logo_url())<span class="logo has-img"><img src="{{ $logo }}" alt=""></span>@else<span class="logo logo-mono">{{ inisial_koperasi() }}</span>@endif
            <span>{{ setting('nama_koperasi') }}</span>
        </a>
        <nav class="nav-links">
            <a href="{{ $anchor ?? '' }}#cara-kerja">Cara Kerja</a>
            <a href="{{ $anchor ?? '' }}#simpanan">Simpanan</a>
            <a href="{{ $anchor ?? '' }}#simulasi">Simulasi</a>
            @if (setting('pendaftaran_online'))<a href="{{ route('daftar.create') }}">Daftar</a>@endif
            <a class="btn btn-gold btn-sm" href="{{ route('login') }}">Masuk</a>
        </nav>
    </div>
</header>
