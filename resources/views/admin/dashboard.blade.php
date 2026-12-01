@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
<div class="page-head">
    <div><h1>Beranda</h1><small>{{ tgl(today(), 'l, d F Y') }}</small></div>
    <div class="actions">
        <a class="btn primary" href="{{ route('admin.savings.create') }}">+ Setoran</a>
        <a class="btn" href="{{ route('admin.loans.create') }}">+ Pinjaman</a>
        <a class="btn" href="{{ route('admin.members.create') }}">+ Anggota</a>
    </div>
</div>

@if (auth()->user()->isAdmin())
    @php($bk = setting('backup_terakhir'))
    @if (! $bk || \Illuminate\Support\Carbon::parse($bk)->lt(now()->subDays(2)))
        <div class="alert warn"><x-icon name="database" /> {{ $bk ? 'Cadangan database terakhir '.\Illuminate\Support\Carbon::parse($bk)->diffForHumans().'.' : 'Belum ada cadangan database.' }}
            <a href="{{ route('admin.system.index') }}">Buka Cadangan &amp; Cek Sistem</a></div>
    @endif
@endif

<div class="grid g4" style="margin-bottom:18px">
    <a class="stat brand" href="{{ route('admin.kas.index') }}" style="text-decoration:none"><div class="label">Saldo Kas &amp; Bank</div><div class="value">{{ rp($saldoKas) }}</div><div class="sub">Tunai {{ rp($kasRingkas['tunai']) }} · Bank {{ rp($kasRingkas['bank']) }}</div></a>
    <div class="stat"><div class="label">Total Simpanan Anggota</div><div class="value">{{ rp($totalSimpanan) }}</div></div>
    <div class="stat"><div class="label">Pinjaman Beredar</div><div class="value">{{ rp($piutang) }}</div><div class="sub">sisa pokok belum kembali</div></div>
    <div class="stat"><div class="label">Anggota Aktif</div><div class="value">{{ $anggotaAktif }}</div>
        <div class="sub">Wajib {{ tgl($periode.'-01', 'F') }}: {{ $sudahWajib }}/{{ $anggotaAktif }} sudah setor · <a href="{{ route('admin.savings.massal') }}">setor massal</a></div></div>
</div>

@php($tf = \App\Models\PaymentConfirmation::with('member')->where('status', 'menunggu')->latest('id')->get())
@if ($tf->isNotEmpty())
<div class="alert warn" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
    <span><x-icon name="card" /> <strong>{{ $tf->count() }}</strong> konfirmasi transfer angsuran menunggu pengecekan ({{ $tf->pluck('member.nama')->take(3)->implode(', ') }}{{ $tf->count() > 3 ? ', …' : '' }}).</span>
    <a class="btn sm primary" href="{{ route('admin.transfers.index') }}">Periksa</a>
</div>
@endif

@if ($pengajuan->isNotEmpty())
<div class="card">
    <h2>Pengajuan Pinjaman Menunggu ({{ $pengajuan->count() }})</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Tanggal</th><th>Anggota</th><th class="num">Jumlah</th><th>Tenor</th><th>Tujuan</th><th></th></tr></thead>
        <tbody>@foreach ($pengajuan as $l)
            <tr><td>{{ tgl($l->tanggal_pengajuan) }}</td><td>{{ $l->member->nama }}<br><small>{{ $l->member->rumah() }}</small></td>
                <td class="num">{{ rp($l->pokok) }}</td><td>{{ $l->tenor }} bln</td><td>{{ $l->tujuan }}</td>
                <td><a class="btn sm primary" href="{{ route('admin.loans.show', $l) }}">Proses</a></td></tr>
        @endforeach</tbody>
    </table></div>
</div>
@endif

<div class="grid g2">
    <div class="card">
        <h2>Angsuran Terlambat</h2>
        @include('admin.loans._tagihan_table', ['items' => $terlambat, 'kosong' => 'Tidak ada tunggakan.'])
        <a href="{{ route('admin.loans.tagihan') }}">Lihat semua tagihan →</a>
    </div>
    <div class="card">
        <h2>Jatuh Tempo 7 Hari ke Depan</h2>
        @include('admin.loans._tagihan_table', ['items' => $jatuhTempo, 'kosong' => 'Tidak ada angsuran jatuh tempo minggu ini.'])
    </div>
</div>

<div class="card">
    <h2>Ringkasan Bulan Ini</h2>
    <div class="grid g4">
        <div><small>Setoran simpanan</small><div class="num" style="text-align:left"><strong>{{ rp(array_sum($bulanIni['setor'])) }}</strong></div></div>
        <div><small>Penarikan simpanan</small><div><strong>{{ rp(array_sum($bulanIni['tarik'])) }}</strong></div></div>
        <div><small>Pinjaman dicairkan</small><div><strong>{{ rp($bulanIni['pencairan']) }}</strong></div></div>
        <div><small>Angsuran diterima</small><div><strong>{{ rp($bulanIni['angsuran_pokok'] + $bulanIni['angsuran_bunga']) }}</strong></div></div>
        <div><small>Pendapatan (bunga+admin+denda+lain)</small><div><strong>{{ rp($bulanIni['pendapatan']) }}</strong></div></div>
        <div><small>Biaya operasional</small><div><strong>{{ rp($bulanIni['biaya']) }}</strong></div></div>
    </div>
</div>
@endsection
