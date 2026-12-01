@extends('layouts.app')
@section('title', 'Pinjaman Saya')
@section('content')
<div class="page-head"><h1>Pinjaman Saya</h1><a class="btn primary" href="{{ route('anggota.pinjaman.ajukan') }}">Ajukan Pinjaman</a></div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>No.</th><th>Tanggal</th><th class="num">Pokok</th><th>Tenor</th><th class="num">Sisa Tagihan</th><th>Status</th></tr></thead>
    <tbody>@forelse ($loans as $l)
        <tr><td><a href="{{ route('anggota.pinjaman.show', $l) }}">{{ $l->no_pinjaman ?? 'Pengajuan #'.$l->id }}</a></td><td>{{ tgl($l->tanggal_cair ?? $l->tanggal_pengajuan) }}</td>
            <td class="num">{{ rp($l->pokok) }}</td><td>{{ $l->tenor }} bln</td><td class="num">{{ $l->status === 'aktif' ? rp($l->sisaTagihan()) : '-' }}</td>
            <td><span class="badge {{ $l->status }}">{{ $l->statusLabel() }}</span></td></tr>
    @empty<tr><td colspan="6" class="empty">Belum pernah meminjam.</td></tr>@endforelse</tbody>
</table></div></div>
@endsection
