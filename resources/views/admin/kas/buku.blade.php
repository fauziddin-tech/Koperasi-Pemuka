@extends('layouts.app')
@section('title', 'Buku Kas '.$akun->label())
@section('content')
<div class="page-head">
    <div><h1>Buku Kas: {{ $akun->label() }}</h1><small>{{ tgl($awal, 'F Y') }}{{ $akun->atas_nama ? ' · a.n. '.$akun->atas_nama : '' }}</small></div>
    <div class="actions no-print">
        <form method="get" class="actions" style="margin:0"><input type="month" name="bulan" value="{{ $bulan }}"><button class="btn">Tampilkan</button></form>
        <button class="btn" data-print><x-icon name="printer" /> Cetak</button>
        <a class="btn" href="{{ route('admin.kas.index') }}">Kembali</a>
    </div>
</div>
<div class="grid g3" style="margin-bottom:18px">
    <div class="stat"><div class="label">Saldo awal {{ tgl($awal, 'd M') }}</div><div class="value">{{ rp($buku['saldo_awal']) }}</div></div>
    <div class="stat"><div class="label">Masuk / Keluar</div><div class="value" style="font-size:1.05rem">+{{ rp(collect($buku['rows'])->sum('masuk')) }}<br>−{{ rp(collect($buku['rows'])->sum('keluar')) }}</div></div>
    <div class="stat brand"><div class="label">Saldo akhir {{ tgl($awal->endOfMonth(), 'd M') }}</div><div class="value">{{ rp($buku['saldo_akhir']) }}</div></div>
</div>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Tanggal</th><th>Uraian</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Saldo</th></tr></thead>
        <tbody>
            <tr><td>{{ tgl($awal) }}</td><td><em>Saldo awal</em></td><td></td><td></td><td class="num">{{ rp($buku['saldo_awal']) }}</td></tr>
            @forelse ($buku['rows'] as $r)
                <tr><td>{{ tgl($r['tanggal']) }}</td><td>{{ $r['uraian'] }}</td><td class="num">{{ $r['masuk'] ? rp($r['masuk']) : '' }}</td><td class="num">{{ $r['keluar'] ? rp($r['keluar']) : '' }}</td><td class="num">{{ rp($r['saldo']) }}</td></tr>
            @empty
                <tr><td colspan="5" class="empty">Tidak ada transaksi pada bulan ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="2">Jumlah</td><td class="num">{{ rp(collect($buku['rows'])->sum('masuk')) }}</td><td class="num">{{ rp(collect($buku['rows'])->sum('keluar')) }}</td><td class="num">{{ rp($buku['saldo_akhir']) }}</td></tr></tfoot>
    </table></div>
</div>
@endsection
