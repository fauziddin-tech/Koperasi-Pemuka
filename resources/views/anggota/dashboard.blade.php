@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
<div class="page-head"><div><h1>Halo, {{ $member->nama }}</h1><small>{{ $member->no_anggota }} · {{ $member->rumah() }}</small></div>
    <a class="btn primary" href="{{ route('anggota.pinjaman.ajukan') }}">Ajukan Pinjaman</a></div>
@unless ($wajibBulanIni)
    <div class="alert warn">Simpanan wajib bulan {{ tgl(today(), 'F Y') }} belum tercatat.
        @if ($noWa && ($link = wa_link($noWa, "Halo pengurus, saya {$member->nama} ({$member->no_anggota}) ingin konfirmasi pembayaran simpanan wajib bulan ".tgl(today(), 'F Y').'.')))
            <a href="{{ $link }}" target="_blank" rel="noopener">Konfirmasi ke pengurus via WhatsApp</a>
        @endif
    </div>
@endunless
<div class="grid g4" style="margin-bottom:18px">
    <div class="stat brand"><div class="label">Total Simpanan</div><div class="value">{{ rp($saldo['total']) }}</div></div>
    <div class="stat"><div class="label">Pokok</div><div class="value">{{ rp($saldo['pokok']) }}</div></div>
    <div class="stat"><div class="label">Wajib</div><div class="value">{{ rp($saldo['wajib']) }}</div></div>
    <div class="stat"><div class="label">Sukarela</div><div class="value">{{ rp($saldo['sukarela']) }}</div></div>
</div>
<div class="card">
    <h2>Pinjaman Aktif &amp; Pengajuan</h2>
    @forelse ($loans as $l)
        @php($next = $l->angsuranBerikutnya())
        <div style="padding:10px 0;border-bottom:1px solid var(--line)">
            <a href="{{ route('anggota.pinjaman.show', $l) }}"><strong>{{ $l->no_pinjaman ?? 'Pengajuan' }}</strong></a> · {{ rp($l->pokok) }} · {{ $l->tenor }} bln
            <span class="badge {{ $l->status }}">{{ $l->statusLabel() }}</span>
            @if ($l->status === 'aktif')
                <a class="btn sm" href="{{ route('anggota.transfer.create', $l) }}" style="float:right"><x-icon name="card" /> Bayar via Transfer</a>
                <div class="muted">Sisa tagihan {{ rp($l->sisaTagihan()) }}@if ($next) · angsuran ke-{{ $next->angsuran_ke }} {{ rp($next->jumlah()) }} jatuh tempo <strong>{{ tgl($next->jatuh_tempo) }}</strong>@if ($next->isTerlambat()) <span class="badge bad">terlambat</span>@endif @endif</div>
            @endif
        </div>
    @empty
        <p class="muted">Tidak ada pinjaman aktif.</p>
    @endforelse
</div>
<div class="card">
    <h2>Transaksi Simpanan Terakhir</h2>
    @include('anggota._simpanan_table', ['savings' => $terakhir])
    <a href="{{ route('anggota.simpanan') }}">Lihat semua →</a>
</div>
@endsection
