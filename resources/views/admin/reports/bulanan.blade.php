@extends('layouts.app')
@section('title', 'Laporan Bulanan')
@section('content')
<div class="page-head">
    <div><h1>Laporan Bulanan</h1><small>Periode {{ tgl($awal, 'd F Y') }} – {{ tgl($akhir, 'd F Y') }}</small></div>
    <div class="actions no-print">
        <form class="filters" method="get" style="margin:0"><input type="month" name="bulan" value="{{ $bulan }}"><button class="btn">Tampilkan</button></form>
        <button class="btn" data-print>Cetak / PDF</button>
    </div>
</div>
<div class="grid g4" style="margin-bottom:18px">
    <div class="stat"><div class="label">Saldo Kas Awal</div><div class="value">{{ rp($saldoAwal) }}</div></div>
    <div class="stat brand"><div class="label">Saldo Kas Akhir</div><div class="value">{{ rp($saldoAkhir) }}</div></div>
    <div class="stat"><div class="label">Total Simpanan Anggota</div><div class="value">{{ rp($totalSimpanan) }}</div></div>
    <div class="stat"><div class="label">Jumlah Anggota</div><div class="value">{{ $anggotaAktif }}</div></div>
</div>
<div class="card">
    <h2>Saldo per Akun Kas</h2>
    @php($awalMap = collect($akunAwal)->mapWithKeys(fn ($r) => [$r['akun']->id => $r['saldo']]))
    <div class="table-wrap"><table>
        <thead><tr><th>Akun</th><th class="num">Saldo {{ tgl($awal, 'd M') }}</th><th class="num">Saldo {{ tgl($akhir, 'd M') }}</th><th class="num">Perubahan</th></tr></thead>
        <tbody>@foreach ($akunAkhir as $r)
            @php($a0 = $awalMap[$r['akun']->id] ?? 0)
            <tr><td>@if ($r['akun']->isBank())<x-icon name="bank" />@else<x-icon name="cash" />@endif {{ $r['akun']->label() }}</td><td class="num">{{ rp($a0) }}</td><td class="num">{{ rp($r['saldo']) }}</td><td class="num">{{ rp($r['saldo'] - $a0) }}</td></tr>
        @endforeach</tbody>
        <tfoot><tr><td>Total</td><td class="num">{{ rp($saldoAwal) }}</td><td class="num">{{ rp($saldoAkhir) }}</td><td class="num">{{ rp($saldoAkhir - $saldoAwal) }}</td></tr></tfoot>
    </table></div>
</div>
<div class="grid g2">
    <div class="card">
        <h2>Arus Kas Masuk</h2>
        <table><tbody>
            @foreach (\App\Models\Saving::JENIS as $k => $v)<tr><td>Setoran {{ $v }}</td><td class="num">{{ rp($rekap['setor'][$k]) }}</td></tr>@endforeach
            <tr><td>Angsuran pokok</td><td class="num">{{ rp($rekap['angsuran_pokok']) }}</td></tr>
            <tr><td>Bunga pinjaman</td><td class="num">{{ rp($rekap['angsuran_bunga']) }}</td></tr>
            <tr><td>Biaya admin pinjaman</td><td class="num">{{ rp($rekap['admin']) }}</td></tr>
            <tr><td>Denda</td><td class="num">{{ rp($rekap['denda']) }}</td></tr>
            @foreach ($rekap['kas_lain'] as $k => $v)@if ((\App\Models\CashEntry::KATEGORI[$k][0] ?? '') === 'masuk')<tr><td>{{ \App\Models\CashEntry::KATEGORI[$k][1] }}</td><td class="num">{{ rp($v) }}</td></tr>@endif @endforeach
            @if ($rekap['aset']['penjualan'])<tr><td>Penjualan inventaris</td><td class="num">{{ rp($rekap['aset']['penjualan']) }}</td></tr>@endif
        </tbody><tfoot><tr><td>Total masuk</td><td class="num">{{ rp($rekap['masuk']) }}</td></tr></tfoot></table>
    </div>
    <div class="card">
        <h2>Arus Kas Keluar</h2>
        <table><tbody>
            @foreach (\App\Models\Saving::JENIS as $k => $v)<tr><td>Penarikan {{ $v }}</td><td class="num">{{ rp($rekap['tarik'][$k]) }}</td></tr>@endforeach
            <tr><td>Pencairan pinjaman</td><td class="num">{{ rp($rekap['pencairan']) }}</td></tr>
            @foreach ($rekap['kas_lain'] as $k => $v)@if ((\App\Models\CashEntry::KATEGORI[$k][0] ?? '') === 'keluar')<tr><td>{{ \App\Models\CashEntry::KATEGORI[$k][1] }}</td><td class="num">{{ rp($v) }}</td></tr>@endif @endforeach
            @if ($rekap['aset']['pembelian'])<tr><td>Pembelian inventaris</td><td class="num">{{ rp($rekap['aset']['pembelian']) }}</td></tr>@endif
        </tbody><tfoot><tr><td>Total keluar</td><td class="num">{{ rp($rekap['keluar']) }}</td></tr></tfoot></table>
    </div>
</div>
<div class="card">
    <h2>Hasil Usaha Bulan Ini</h2>
    <dl class="kv"><dt>Pendapatan (bunga + admin + denda + lain-lain)</dt><dd>{{ rp($rekap['pendapatan']) }}</dd><dt>Biaya (operasional{{ $rekap['aset']['penyusutan'] ? ' + penyusutan '.rp($rekap['aset']['penyusutan']) : '' }})</dt><dd>{{ rp($rekap['biaya']) }}</dd><dt><strong>Sisa hasil usaha</strong></dt><dd><strong>{{ rp($rekap['pendapatan'] - $rekap['biaya']) }}</strong></dd></dl>
</div>
<div class="card">
    <h2>Pinjaman Dicairkan</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>No.</th><th>Anggota</th><th>Tanggal</th><th class="num">Pokok</th><th>Tenor</th></tr></thead>
        <tbody>@forelse ($pinjamanCair as $l)<tr><td>{{ $l->no_pinjaman }}</td><td>{{ $l->member->nama }}</td><td>{{ tgl($l->tanggal_cair) }}</td><td class="num">{{ rp($l->pokok) }}</td><td>{{ $l->tenor }} bln</td></tr>@empty<tr><td colspan="5" class="empty">Tidak ada.</td></tr>@endforelse</tbody>
    </table></div>
</div>
<div class="card">
    <h2>Tunggakan per {{ tgl($akhir) }}</h2>
    @include('admin.loans._tagihan_table', ['items' => $tunggakan, 'kosong' => 'Tidak ada tunggakan.'])
</div>
@endsection
