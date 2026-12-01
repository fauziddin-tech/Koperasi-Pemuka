@extends('layouts.app')
@section('title', 'SHU')
@section('content')
<div class="page-head"><div><h1>Sisa Hasil Usaha (SHU)</h1><small>SHU = pendapatan (bunga + admin + denda + pendapatan lain) − biaya operasional, per tahun buku.</small></div></div>
<div class="grid g2">
    <div class="card">
        <h2>Estimasi Tahun {{ $tahun }} (s.d. hari ini)</h2>
        <dl class="kv">
            <dt>Bunga pinjaman</dt><dd>{{ rp($estimasi['angsuran_bunga']) }}</dd>
            <dt>Biaya admin</dt><dd>{{ rp($estimasi['admin']) }}</dd>
            <dt>Denda</dt><dd>{{ rp($estimasi['denda']) }}</dd>
            <dt>Pendapatan lain</dt><dd>{{ rp($estimasi['kas_lain']['pendapatan_lain'] ?? 0) }}</dd>
            <dt>Biaya operasional{{ $estimasi['aset']['penyusutan'] ? ' & penyusutan' : '' }}</dt><dd>− {{ rp($estimasi['biaya']) }}</dd>
            <dt><strong>Estimasi SHU</strong></dt><dd><strong>{{ rp($estimasi['pendapatan'] - $estimasi['biaya']) }}</strong></dd>
        </dl>
    </div>
    @if (auth()->user()->isAdmin())
    <div class="card">
        <h2>Hitung SHU</h2>
        <form method="post" action="{{ route('admin.shu.store') }}" class="stack">
            @csrf
            <div class="field"><label>Tahun buku</label><input type="number" name="tahun" value="{{ old('tahun', $tahun - (today()->month < 12 ? 1 : 0)) }}" min="2000" max="{{ $tahun }}" required></div>
            <div class="grid g2">
                <div class="field"><label>Jasa Modal (%)</label><input type="number" step="0.01" name="jasa_modal" value="{{ old('jasa_modal', $persen['jasa_modal']) }}" required><div class="hint">dibagi menurut saldo simpanan</div></div>
                <div class="field"><label>Jasa Usaha (%)</label><input type="number" step="0.01" name="jasa_usaha" value="{{ old('jasa_usaha', $persen['jasa_usaha']) }}" required><div class="hint">dibagi menurut bunga yang dibayar</div></div>
                <div class="field"><label>Dana Cadangan (%)</label><input type="number" step="0.01" name="cadangan" value="{{ old('cadangan', $persen['cadangan']) }}" required></div>
                <div class="field"><label>Pengurus, sosial, pendidikan, dll (%)</label><input type="number" step="0.01" name="lainnya" value="{{ old('lainnya', $persen['lainnya']) }}" required></div>
            </div>
            <div class="hint">Total harus 100%. Persentase mengikuti keputusan Rapat Anggota / AD-ART.</div>
            <div><button class="btn primary">Hitung</button></div>
        </form>
    </div>
    @endif
</div>
<div class="card">
    <h2>Riwayat SHU</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Tahun</th><th class="num">Pendapatan</th><th class="num">Biaya</th><th class="num">SHU Bersih</th><th class="num">Dibagikan ke Anggota</th><th>Status</th></tr></thead>
        <tbody>@forelse ($periods as $p)
            <tr><td><a href="{{ route('admin.shu.show', $p) }}">{{ $p->tahun }}</a></td><td class="num">{{ rp($p->pendapatan) }}</td><td class="num">{{ rp($p->biaya) }}</td>
                <td class="num">{{ rp($p->shu_bersih) }}</td><td class="num">{{ rp($p->total_jasa_modal + $p->total_jasa_usaha) }}</td><td><span class="badge {{ $p->status }}">{{ ucfirst($p->status) }}</span></td></tr>
        @empty<tr><td colspan="6" class="empty">Belum ada perhitungan SHU.</td></tr>@endforelse</tbody>
    </table></div>
</div>
@endsection
