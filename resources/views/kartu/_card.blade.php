@php($m = $card['member'])
<div class="kartu">
    <div class="k-head">
        @if ($logo = logo_url())<div class="k-logo has-img"><img src="{{ $logo }}" alt=""></div>@else<div class="k-logo">🤝</div>@endif
        <div style="min-width:0"><div class="k-org">{{ setting('nama_koperasi') }}</div><div class="k-title">KARTU ANGGOTA</div></div>
    </div>
    <div class="k-body">
        <div class="k-foto">@if ($foto = $m->fotoUrl())<img src="{{ $foto }}" alt="">@else<span>{{ $m->inisial() }}</span>@endif</div>
        <div class="k-info">
            <div class="k-nama">{{ $m->nama }}</div>
            <div class="k-no">{{ $m->no_anggota }}</div>
            <div class="k-row">Rumah: <b>{{ $m->rumah() }}</b></div>
            <div class="k-row">Anggota sejak: <b>{{ tgl($m->tanggal_masuk, 'd F Y') }}</b></div>
        </div>
        <div class="k-qr">{!! $card['qr'] !!}<small>Pindai untuk<br>verifikasi</small></div>
    </div>
    <div class="k-foot">{{ setting('alamat_koperasi') ?: 'Berlaku selama terdaftar sebagai anggota aktif' }}</div>
    @if ($m->status !== 'aktif')<div class="k-stamp">TIDAK AKTIF</div>@endif
</div>
