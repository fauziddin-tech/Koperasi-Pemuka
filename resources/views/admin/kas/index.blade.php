@extends('layouts.app')
@section('title', 'Kas & Bank')
@section('content')
<div class="page-head"><div><h1>Kas &amp; Bank</h1><small>Saldo per akun per {{ tgl(today(), 'd F Y') }}. Klik akun untuk melihat buku kas (cocokkan dengan mutasi rekening / uang fisik).</small></div></div>
<div class="grid g3" style="margin-bottom:18px">
    <div class="stat brand"><div class="label">Total Kas &amp; Bank</div><div class="value">{{ rp($ringkas['total']) }}</div></div>
    <div class="stat"><div class="label"><x-icon name="cash" /> Tunai</div><div class="value">{{ rp($ringkas['tunai']) }}</div></div>
    <div class="stat"><div class="label"><x-icon name="bank" /> Bank / e-wallet</div><div class="value">{{ rp($ringkas['bank']) }}</div></div>
</div>
<div class="card">
    <h2>Saldo per Akun</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Akun</th><th>Jenis</th><th class="num">Saldo</th><th></th></tr></thead>
        <tbody>@foreach ($saldo as $r)
            <tr><td><strong>{{ $r['akun']->label() }}</strong>@if ($r['akun']->atas_nama)<br><small>a.n. {{ $r['akun']->atas_nama }}</small>@endif @unless ($r['akun']->aktif)<span class="badge">nonaktif</span>@endunless</td>
                <td>{{ $r['akun']->isBank() ? 'Bank / e-wallet' : 'Tunai' }}</td>
                <td class="num" @if ($r['saldo'] < 0) style="color:var(--danger)" @endif><strong>{{ rp($r['saldo']) }}</strong></td>
                <td><a class="btn sm" href="{{ route('admin.kas.buku', $r['akun']) }}">Buku Kas</a></td></tr>
        @endforeach</tbody>
        <tfoot><tr><td colspan="2">Total</td><td class="num">{{ rp($ringkas['total']) }}</td><td></td></tr></tfoot>
    </table></div>
    @if (collect($saldo)->contains(fn ($r) => $r['saldo'] < 0))<div class="alert warn" style="margin-top:10px">Ada akun bersaldo minus. Biasanya karena transaksi dicatat di akun yang keliru atau pindah buku belum dicatat.</div>@endif
</div>
<div class="grid g2">
    <div class="card">
        <h2>Pindah Buku</h2>
        <p class="muted" style="margin-top:-6px">Mis. menyetor uang tunai ke bank, atau menarik uang dari bank untuk pencairan tunai.</p>
        <form method="post" action="{{ route('admin.kas.transfer') }}" class="stack">
            @csrf
            <div class="grid g2">
                @include('partials.kas-select', ['name' => 'dari_id', 'label' => 'Dari akun'])
                @include('partials.kas-select', ['name' => 'ke_id', 'label' => 'Ke akun', 'selected' => optional($akun->firstWhere('jenis', 'bank'))->id])
            </div>
            <div class="grid g2">
                <div class="field"><label>Jumlah (Rp)</label><input type="text" name="jumlah" value="{{ old('jumlah') }}" data-rupiah inputmode="numeric" required></div>
                <div class="field"><label>Tanggal</label><input type="date" name="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
            </div>
            <div class="field"><label>Keterangan</label><input type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" placeholder="mis. Setor tunai ke BRI"></div>
            <div><button class="btn primary">Simpan</button></div>
        </form>
    </div>
    <div class="card">
        <h2>Riwayat Pindah Buku</h2>
        <div class="table-wrap"><table>
            <thead><tr><th>Tanggal</th><th>Dari → Ke</th><th class="num">Jumlah</th>@if (auth()->user()->isAdmin())<th></th>@endif</tr></thead>
            <tbody>@forelse ($mutasi as $t)
                <tr><td>{{ tgl($t->tanggal) }}</td><td>{{ $t->dari->label() }} → {{ $t->ke->label() }}@if ($t->keterangan)<br><small>{{ $t->keterangan }}</small>@endif</td><td class="num">{{ rp($t->jumlah) }}</td>
                    @if (auth()->user()->isAdmin())<td><form method="post" action="{{ route('admin.kas.transfer.destroy', $t) }}" data-confirm="Hapus pindah buku ini?">@csrf @method('delete')<button class="btn link danger sm">Hapus</button></form></td>@endif</tr>
            @empty<tr><td colspan="4" class="empty">Belum ada.</td></tr>@endforelse</tbody>
        </table></div>
    </div>
</div>
@if (auth()->user()->isAdmin())
<div class="card">
    <h2>Kelola Akun</h2>
    <p class="muted" style="margin-top:-6px">Rekening yang dicentang "tampil" ditunjukkan kepada anggota pada halaman Bayar via Transfer.</p>
    <div class="table-wrap"><table>
        <thead><tr><th>Akun</th><th>Bank / e-wallet</th><th>No. rekening</th><th>Atas nama</th><th>Tampil ke anggota</th><th>Aktif</th><th></th></tr></thead>
        <tbody>@foreach ($akun as $a)
            <tr><form method="post" action="{{ route('admin.kas.akun.update', $a) }}">@csrf @method('put')
                @if ($a->jenis === 'tunai')
                    <td colspan="4"><input type="text" name="nama" value="{{ $a->nama }}" maxlength="80" required style="max-width:260px"> <small class="muted">(uang tunai di bendahara)</small></td><td>-</td><td><x-icon name="check" style="color:var(--brand)" /></td>
                @else
                    <td><small class="muted">#{{ $a->id }}</small></td>
                    <td><input type="text" name="bank" value="{{ $a->bank }}" maxlength="40" required></td>
                    <td><input type="text" name="nomor" value="{{ $a->nomor }}" maxlength="30" required inputmode="numeric"></td>
                    <td><input type="text" name="atas_nama" value="{{ $a->atas_nama }}" maxlength="80"></td>
                    <td><input type="checkbox" name="tampil_transfer" value="1" @checked($a->tampil_transfer)></td>
                    <td><input type="checkbox" name="aktif" value="1" @checked($a->aktif)></td>
                @endif
                <td><button class="btn sm">Simpan</button></td>
            </form></tr>
        @endforeach</tbody>
    </table></div>
    <h3 style="margin-top:16px">Tambah Rekening</h3>
    <form method="post" action="{{ route('admin.kas.akun.store') }}" class="filters" style="margin:0">
        @csrf
        <div class="field"><label>Bank / e-wallet</label><input type="text" name="bank" maxlength="40" placeholder="BRI / BSI / DANA" required></div>
        <div class="field"><label>Nomor</label><input type="text" name="nomor" maxlength="30" inputmode="numeric" required></div>
        <div class="field"><label>Atas nama</label><input type="text" name="atas_nama" maxlength="80"></div>
        <label class="check" style="align-self:center"><input type="checkbox" name="tampil_transfer" value="1" checked> Tampil ke anggota</label>
        <button class="btn primary">Tambah</button>
    </form>
</div>
@endif
@endsection
