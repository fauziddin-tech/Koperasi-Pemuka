@extends('layouts.app')
@section('title', 'Konfirmasi Transfer')
@section('content')
<div class="page-head"><div><h1>Konfirmasi Transfer</h1><small>Bukti transfer angsuran dari anggota. Cocokkan dengan mutasi rekening koperasi sebelum menerima.</small></div></div>
<div class="tabs">@foreach (['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $k => $v)<a href="{{ route('admin.transfers.index', ['status' => $k]) }}" @class(['on' => $status === $k])>{{ $v }}</a>@endforeach</div>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Dikirim</th><th>Anggota</th><th>Pinjaman</th><th>Tgl Transfer</th><th class="num">Ditransfer</th><th class="num">Tagihan</th><th>Status</th><th></th></tr></thead>
        <tbody>@forelse ($items as $c)
            <tr>
                <td>{{ $c->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $c->member->nama }}<br><small>{{ $c->member->rumah() }}</small></td>
                <td>{{ $c->loan->no_pinjaman }}<br><small>{{ $c->jumlah_angsuran }} angsuran</small></td>
                <td>{{ tgl($c->tanggal_transfer) }}<br><small>{{ $c->bank_pengirim }} · {{ $c->nama_pengirim }}</small></td>
                <td class="num"><strong>{{ rp($c->jumlah_transfer) }}</strong></td>
                <td class="num">{{ rp($c->jumlah_tagihan) }}@if ($c->jumlah_transfer !== $c->jumlah_tagihan)<br><span class="badge warn">selisih {{ rp($c->jumlah_transfer - $c->jumlah_tagihan) }}</span>@endif</td>
                <td><span class="badge {{ $c->status === 'diterima' ? 'ok' : ($c->status === 'ditolak' ? 'bad' : 'warn') }}">{{ $c->statusLabel() }}</span></td>
                <td><a class="btn sm {{ $c->status === 'menunggu' ? 'primary' : '' }}" href="{{ route('admin.transfers.show', $c) }}">{{ $c->status === 'menunggu' ? 'Periksa' : 'Lihat' }}</a></td>
            </tr>
        @empty<tr><td colspan="8" class="empty">Tidak ada konfirmasi transfer.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $items->links() }}
</div>
@endsection
