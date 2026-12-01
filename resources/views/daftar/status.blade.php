@extends('daftar.layout')
@section('title', 'Cek Status Pendaftaran')
@section('meta')<meta name="robots" content="noindex">@endsection
@section('eyebrow', 'Pendaftaran anggota')
@section('heading', 'Cek status pendaftaran')
@section('lead', 'Masukkan kode pendaftaran dan No. HP yang Anda pakai saat mendaftar.')

@section('content')
<div class="pub-grid">
    <div>
        <form method="get" action="{{ route('daftar.status') }}" class="panel">
            <div class="fgrid">
                <div class="ff @error('kode') has-err @enderror">
                    <label for="kode">Kode pendaftaran</label>
                    <input id="kode" name="kode" value="{{ request('kode') }}" placeholder="DF-XXXXXX" autocapitalize="characters" required>
                </div>
                <div class="ff @error('no_hp') has-err @enderror">
                    <label for="no_hp">No. HP</label>
                    <input id="no_hp" name="no_hp" value="{{ request('no_hp') }}" inputmode="tel" placeholder="08xxxxxxxxxx" required>
                </div>
                <div class="full"><button class="btn btn-green" type="submit">Cek Status</button></div>
            </div>
        </form>

        @if ($hasil === false)
            <div class="panel"><div class="notice bad" style="margin:0">Data tidak ditemukan. Periksa kembali kode dan No. HP Anda.</div></div>
        @elseif ($hasil)
            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px">
                    <h2 style="margin:0">{{ $hasil->kode }} · {{ $hasil->nama }}</h2>
                    <span class="pill {{ $hasil->status }}">{{ $hasil->statusLabel() }}</span>
                </div>
                <p class="muted" style="font-size:14.5px">Dikirim {{ $hasil->created_at->format('d/m/Y H:i') }}@if ($hasil->diproses_at) · diproses {{ $hasil->diproses_at->format('d/m/Y') }}@endif</p>
                @if ($hasil->status === 'menunggu')
                    <div class="notice warn" style="margin:16px 0 0">Pengajuan Anda sedang menunggu pemeriksaan pengurus. Mohon ditunggu, atau hubungi pengurus bila sudah lebih dari 3 hari.</div>
                @elseif ($hasil->status === 'diterima')
                    <div class="notice ok" style="margin:16px 0 0">Selamat, Anda sudah menjadi anggota{{ "" }}@if ($hasil->member) dengan No. Anggota <strong>{{ $hasil->member->no_anggota }}</strong>@endif. Info login portal (No. HP + PIN) dikirim pengurus lewat WhatsApp.</div>
                    <p style="margin-top:16px"><a class="btn btn-gold" href="{{ route('login') }}">Masuk ke Portal</a></p>
                @else
                    <div class="notice bad" style="margin:16px 0 0">Pengajuan belum dapat diterima.@if ($hasil->alasan_tolak) Alasan: {{ $hasil->alasan_tolak }}@endif</div>
                @endif
            </div>
        @endif
    </div>
    <aside class="panel">
        <h2>Belum mendaftar?</h2>
        <p class="muted" style="font-size:15px;margin-bottom:14px">Isi formulir pendaftaran online, hanya 2 menit.</p>
        <a class="btn btn-gold btn-sm" href="{{ route('daftar.create') }}">Daftar sekarang</a>
    </aside>
</div>
@endsection
