@php($m = $card['member'])
<div class="kartu">
    <div class="k-head">
        @if ($logo = logo_url())<div class="k-logo has-img"><img src="{{ $logo }}" alt=""></div>@else<div class="k-logo" style="font-weight:800;font-size:3mm;letter-spacing:.02em">{{ inisial_koperasi() }}</div>@endif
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
        @php($ttd = ttd_url())
        @php($ketua = setting('nama_ketua'))
        @if ($ttd || $ketua)
            <div class="k-side">
                <div class="k-qr k-qr-sm">{!! $card['qr'] !!}<small>Pindai verifikasi</small></div>
                <div class="k-ttd">
                    <div class="k-ttd-jab">{{ setting('jabatan_ttd') ?: 'Ketua' }},</div>
                    <div class="k-ttd-img">@if ($ttd)<img src="{{ $ttd }}" alt="">@endif</div>
                    <div class="k-ttd-nama">{{ $ketua ?: ' ' }}</div>
                </div>
            </div>
        @else
            <div class="k-qr">{!! $card['qr'] !!}<small>Pindai untuk<br>verifikasi</small></div>
        @endif
    </div>
    <div class="k-foot">{{ setting('alamat_koperasi') ?: 'Berlaku selama terdaftar sebagai anggota aktif' }}</div>
    @if ($m->status !== 'aktif')<div class="k-stamp">TIDAK AKTIF</div>@endif
</div>
