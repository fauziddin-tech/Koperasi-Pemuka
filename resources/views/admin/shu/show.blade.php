@extends('layouts.app')
@section('title', 'SHU '.$period->tahun)
@section('content')
<div class="page-head">
    <div><h1>SHU Tahun {{ $period->tahun }}</h1><small><span class="badge {{ $period->status }}">{{ ucfirst($period->status) }}</span></small></div>
    <button class="btn no-print" onclick="window.print()">Cetak</button>
</div>
<div class="grid g4" style="margin-bottom:18px">
    <div class="stat"><div class="label">Pendapatan</div><div class="value">{{ rp($period->pendapatan) }}</div></div>
    <div class="stat"><div class="label">Biaya</div><div class="value">{{ rp($period->biaya) }}</div></div>
    <div class="stat brand"><div class="label">SHU Bersih</div><div class="value">{{ rp($period->shu_bersih) }}</div></div>
    <div class="stat"><div class="label">Dibagikan ke Anggota</div><div class="value">{{ rp($period->allocations->sum('total')) }}</div></div>
</div>
<div class="card">
    <h2>Alokasi</h2>
    @php($shu = max(0, $period->shu_bersih))
    <dl class="kv">
        <dt>Jasa Modal ({{ $period->persen_jasa_modal }}%)</dt><dd>{{ rp($period->total_jasa_modal) }}</dd>
        <dt>Jasa Usaha ({{ $period->persen_jasa_usaha }}%)</dt><dd>{{ rp($period->total_jasa_usaha) }}</dd>
        <dt>Dana Cadangan ({{ $period->persen_cadangan }}%)</dt><dd>{{ rp(floor($shu * $period->persen_cadangan / 100)) }}</dd>
        <dt>Pengurus/sosial/dll ({{ $period->persen_lainnya }}%)</dt><dd>{{ rp(floor($shu * $period->persen_lainnya / 100)) }}</dd>
    </dl>
    @if ($period->shu_bersih <= 0)<div class="alert warn" style="margin-top:12px">SHU tahun ini tidak positif, tidak ada yang dibagikan.</div>@endif
</div>
@if ($period->status === 'draft' && auth()->user()->isAdmin())
<div class="card no-print">
    <h2>Finalkan &amp; Bagikan</h2>
    <p class="muted">Setelah final, angka tidak bisa dihitung ulang. Uang SHU anggota akan dicatat keluar dari kas.</p>
    <form method="post" action="{{ route('admin.shu.finalize', $period) }}" class="stack" data-confirm="Finalkan SHU {{ $period->tahun }}? Tindakan ini tidak bisa dibatalkan.">
        @csrf
        <label class="check"><input type="radio" name="metode" value="sukarela" checked> Masukkan ke <strong>simpanan sukarela</strong> masing-masing anggota (uang tetap di koperasi)</label>
        <label class="check"><input type="radio" name="metode" value="tunai"> Dibayar <strong>tunai</strong> ke anggota</label>
        @include('partials.kas-select', ['name' => 'kas_account_id', 'label' => 'Akun kas', 'hint' => 'Untuk metode tunai: akun asal pembayaran SHU.'])
        <div><button class="btn primary">Finalkan</button></div>
    </form>
</div>
@endif
<div class="card">
    <h2>SHU per Anggota</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Anggota</th><th class="num">Saldo Simpanan 31/12</th><th class="num">Bunga Dibayar</th><th class="num">Jasa Modal</th><th class="num">Jasa Usaha</th><th class="num">Total SHU</th></tr></thead>
        <tbody>@forelse ($period->allocations as $a)
            <tr><td>{{ $a->member->nama }} <small>{{ $a->member->no_anggota }}</small></td><td class="num">{{ rp($a->saldo_simpanan) }}</td><td class="num">{{ rp($a->bunga_dibayar) }}</td>
                <td class="num">{{ rp($a->jasa_modal) }}</td><td class="num">{{ rp($a->jasa_usaha) }}</td><td class="num"><strong>{{ rp($a->total) }}</strong></td></tr>
        @empty<tr><td colspan="6" class="empty">Tidak ada anggota.</td></tr>@endforelse</tbody>
        <tfoot><tr><td>Total</td><td class="num">{{ rp($period->allocations->sum('saldo_simpanan')) }}</td><td class="num">{{ rp($period->allocations->sum('bunga_dibayar')) }}</td><td class="num">{{ rp($period->allocations->sum('jasa_modal')) }}</td><td class="num">{{ rp($period->allocations->sum('jasa_usaha')) }}</td><td class="num">{{ rp($period->allocations->sum('total')) }}</td></tr></tfoot>
    </table></div>
</div>
@endsection
