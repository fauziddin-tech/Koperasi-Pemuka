@extends('layouts.app')
@section('title', 'Saldo Anggota')
@section('content')
<div class="page-head">
    <div><h1>Saldo Simpanan &amp; Pinjaman Anggota</h1><small>Per {{ tgl(today(), 'd F Y') }}</small></div>
    <div class="actions no-print"><a class="btn" href="{{ route('admin.reports.saldo.csv') }}">Unduh Excel (CSV)</a><button class="btn" onclick="window.print()">Cetak</button></div>
</div>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>No.</th><th>Nama</th><th>Rumah</th><th class="num">Pokok</th><th class="num">Wajib</th><th class="num">Sukarela</th><th class="num">Total Simpanan</th><th class="num">Sisa Pinjaman</th></tr></thead>
        <tbody>@forelse ($rows as $r)
            <tr><td>{{ $r['member']->no_anggota }}</td><td><a href="{{ route('admin.members.show', $r['member']) }}">{{ $r['member']->nama }}</a> @if ($r['member']->status === 'keluar')<span class="badge keluar">keluar</span>@endif</td>
                <td>{{ $r['member']->rumah() }}</td><td class="num">{{ rp($r['saldo']['pokok'], false) }}</td><td class="num">{{ rp($r['saldo']['wajib'], false) }}</td>
                <td class="num">{{ rp($r['saldo']['sukarela'], false) }}</td><td class="num"><strong>{{ rp($r['saldo']['total'], false) }}</strong></td><td class="num">{{ rp($r['sisa_pinjaman'], false) }}</td></tr>
        @empty<tr><td colspan="8" class="empty">Belum ada anggota.</td></tr>@endforelse</tbody>
        <tfoot><tr><td colspan="3">Total</td>
            @foreach (['pokok', 'wajib', 'sukarela', 'total'] as $k)<td class="num">{{ rp(collect($rows)->sum(fn ($r) => $r['saldo'][$k]), false) }}</td>@endforeach
            <td class="num">{{ rp(collect($rows)->sum('sisa_pinjaman'), false) }}</td></tr></tfoot>
    </table></div>
</div>
@endsection
