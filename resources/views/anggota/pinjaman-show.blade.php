@extends('layouts.app')
@section('title', 'Detail Pinjaman')
@section('content')
<div class="page-head"><div><h1>{{ $loan->no_pinjaman ?? 'Pengajuan Pinjaman' }}</h1><span class="badge {{ $loan->status }}">{{ $loan->statusLabel() }}</span></div></div>
<div class="grid g4" style="margin-bottom:18px">
    <div class="stat"><div class="label">Pokok</div><div class="value">{{ rp($loan->pokok) }}</div><div class="sub">{{ $loan->tenor }} bulan · bunga {{ $loan->bunga_persen }}%/bln</div></div>
    <div class="stat"><div class="label">Angsuran / bulan</div><div class="value">{{ rp(intdiv($loan->pokok, $loan->tenor) + $loan->bungaPerBulan()) }}</div></div>
    <div class="stat"><div class="label">Biaya Admin</div><div class="value">{{ rp($loan->biaya_admin) }}</div></div>
    <div class="stat brand"><div class="label">Sisa Tagihan</div><div class="value">{{ $loan->status === 'aktif' ? rp($loan->sisaTagihan()) : '-' }}</div></div>
</div>
@if ($loan->status === 'pengajuan')<div class="alert warn">Pengajuan sedang menunggu persetujuan pengurus.</div>@endif
@if ($loan->status === 'ditolak')<div class="alert error">Pengajuan ditolak. {{ $loan->catatan }}</div>@endif
@if ($loan->installments->isNotEmpty())
<div class="card"><h2>Jadwal Angsuran</h2><div class="table-wrap"><table>
    <thead><tr><th>Ke</th><th>Jatuh Tempo</th><th class="num">Pokok</th><th class="num">Bunga</th><th class="num">Jumlah</th><th>Status</th></tr></thead>
    <tbody>@foreach ($loan->installments as $i)
        <tr><td>{{ $i->angsuran_ke }}</td><td>{{ tgl($i->jatuh_tempo) }}</td><td class="num">{{ rp($i->pokok) }}</td><td class="num">{{ rp($i->bunga) }}</td><td class="num">{{ rp($i->jumlah()) }}</td>
            <td>@if ($i->isLunas())<span class="badge ok">Dibayar {{ tgl($i->tanggal_bayar) }}</span>@elseif ($i->isTerlambat())<span class="badge bad">Terlambat</span>@else<span class="badge">Belum</span>@endif</td></tr>
    @endforeach</tbody>
</table></div></div>
@endif
@endsection
