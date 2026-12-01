@extends('layouts.app')
@section('title', 'Detail Pinjaman')
@section('content')
<div class="page-head"><div><h1>{{ $loan->no_pinjaman ?? 'Pengajuan Pinjaman' }}</h1><span class="badge {{ $loan->status }}">{{ $loan->statusLabel() }}</span></div>
    @if ($loan->status === 'aktif')<a class="btn primary" href="{{ route('anggota.transfer.create', $loan) }}"><x-icon name="card" /> Bayar via Transfer</a>@endif</div>
<div class="grid g4" style="margin-bottom:18px">
    <div class="stat"><div class="label">Pokok</div><div class="value">{{ rp($loan->pokok) }}</div><div class="sub">{{ $loan->tenor }} bulan · bunga {{ $loan->bunga_persen }}%/bln</div></div>
    <div class="stat"><div class="label">Angsuran / bulan</div><div class="value">{{ rp(intdiv($loan->pokok, $loan->tenor) + $loan->bungaPerBulan()) }}</div></div>
    <div class="stat"><div class="label">Biaya Admin</div><div class="value">{{ rp($loan->biaya_admin) }}</div></div>
    <div class="stat brand"><div class="label">Sisa Tagihan</div><div class="value">{{ $loan->status === 'aktif' ? rp($loan->sisaTagihan()) : '-' }}</div></div>
</div>
@if ($loan->status === 'pengajuan')<div class="alert warn">Pengajuan sedang menunggu persetujuan pengurus.</div>@endif
@if ($loan->status === 'ditolak')<div class="alert error">Pengajuan ditolak. {{ $loan->catatan }}</div>@endif
@php($konfirmasi = \App\Models\PaymentConfirmation::where('loan_id', $loan->id)->latest('id')->get())
@if ($konfirmasi->isNotEmpty())
<div class="card"><h2>Konfirmasi Transfer</h2><div class="table-wrap"><table>
    <thead><tr><th>Tanggal transfer</th><th class="num">Jumlah</th><th>Angsuran</th><th>Status</th><th>Bukti</th></tr></thead>
    <tbody>@foreach ($konfirmasi as $k)
        <tr><td>{{ tgl($k->tanggal_transfer) }}</td><td class="num">{{ rp($k->jumlah_transfer) }}</td><td>{{ $k->jumlah_angsuran }}x</td>
            <td><span class="badge {{ $k->status === 'diterima' ? 'ok' : ($k->status === 'ditolak' ? 'bad' : 'warn') }}">{{ $k->statusLabel() }}</span>@if ($k->status === 'ditolak')<br><small class="err">{{ $k->alasan_tolak }}</small>@endif</td>
            <td><a href="{{ route('transfer.bukti', $k) }}" target="_blank" rel="noopener">Lihat</a></td></tr>
    @endforeach</tbody>
</table></div></div>
@endif
@if ($loan->installments->isNotEmpty())
<div class="card"><h2>Jadwal Angsuran</h2><div class="table-wrap"><table>
    <thead><tr><th>Ke</th><th>Jatuh Tempo</th><th class="num">Pokok</th><th class="num">Bunga</th><th class="num">Jumlah</th><th>Status</th></tr></thead>
    <tbody>@foreach ($loan->installments as $i)
        <tr><td>{{ $i->angsuran_ke }}</td><td>{{ tgl($i->jatuh_tempo) }}</td><td class="num">{{ rp($i->pokok) }}</td><td class="num">{{ rp($i->bunga) }}</td><td class="num">{{ rp($i->jumlah()) }}</td>
            <td>@if ($i->isLunas())<span class="badge ok">Dibayar {{ tgl($i->tanggal_bayar) }}{{ $i->metode === 'transfer' ? ' (transfer)' : '' }}</span> <a href="{{ route('slip.angsuran', ['ids' => [$i->id]]) }}" target="_blank" rel="noopener" title="Slip" aria-label="Slip"><x-icon name="receipt" /></a>@elseif ($i->isTerlambat())<span class="badge bad">Terlambat</span>@else<span class="badge">Belum</span>@endif</td></tr>
    @endforeach</tbody>
</table></div></div>
@endif
@endsection
