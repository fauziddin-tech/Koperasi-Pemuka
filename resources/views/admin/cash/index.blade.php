@extends('layouts.app')
@section('title', 'Kas Umum')
@section('content')
<div class="page-head">
    <div><h1>Kas Umum</h1><small>Pemasukan &amp; pengeluaran di luar simpanan/pinjaman: biaya ATK, konsumsi rapat, pendapatan lain, modal hibah, dll.</small></div>
    <div class="stat brand" style="min-width:220px"><div class="label">Saldo Kas Hari Ini</div><div class="value">{{ rp($saldoKas) }}</div></div>
</div>
<div class="grid g2">
    <div class="card">
        <h2>Catat Transaksi Kas</h2>
        <form method="post" action="{{ route('admin.cash.store') }}" class="stack">
            @csrf
            <div class="field"><label>Kategori</label><select name="kategori" required>
                @foreach ($kategori as $k => [$tipe, $label])<option value="{{ $k }}" @selected(old('kategori') === $k)>{{ $tipe === 'masuk' ? '⬆' : '⬇' }} {{ $label }}</option>@endforeach
            </select></div>
            <div class="grid g2">
                <div class="field"><label>Jumlah (Rp)</label><input type="text" name="jumlah" value="{{ old('jumlah') }}" data-rupiah inputmode="numeric" required></div>
                <div class="field"><label>Tanggal</label><input type="date" name="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
            </div>
            <div class="field"><label>Keterangan</label><input type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" required></div>
            <div><button class="btn primary">Simpan</button></div>
        </form>
    </div>
    <div class="card">
        <h2>Catatan</h2>
        <p class="muted">Setoran/penarikan simpanan, pencairan pinjaman, angsuran, biaya admin, dan denda <strong>otomatis</strong> masuk ke perhitungan kas. Halaman ini hanya untuk transaksi lain.</p>
        <p class="muted"><strong>Biaya Operasional</strong> dan <strong>Pendapatan Lain-lain</strong> dihitung dalam SHU. <strong>Modal/Hibah</strong> menambah kas tapi bukan pendapatan.</p>
    </div>
</div>
<div class="card">
    <form class="filters" method="get"><div class="field"><label>Bulan</label><input type="month" name="bulan" value="{{ $bulan }}"></div><button class="btn">Tampilkan</button></form>
    <div class="table-wrap"><table>
        <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="num">Masuk</th><th class="num">Keluar</th><th>Petugas</th>@if (auth()->user()->isAdmin())<th></th>@endif</tr></thead>
        <tbody>
        @forelse ($entries as $e)
            <tr><td>{{ tgl($e->tanggal) }}</td><td>{{ $e->kategoriLabel() }}</td><td>{{ $e->keterangan }}</td>
                <td class="num">{{ $e->tipe === 'masuk' ? rp($e->jumlah) : '' }}</td><td class="num">{{ $e->tipe === 'keluar' ? rp($e->jumlah) : '' }}</td>
                <td><small>{{ $e->petugas?->name }}</small></td>
                @if (auth()->user()->isAdmin())<td>@if ($e->kategori !== 'pembagian_shu')<form method="post" action="{{ route('admin.cash.destroy', $e) }}" data-confirm="Hapus transaksi kas ini?">@csrf @method('delete')<button class="btn link danger sm">Hapus</button></form>@endif</td>@endif
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Tidak ada transaksi kas pada bulan ini.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr><td colspan="3">Total</td><td class="num">{{ rp($entries->where('tipe', 'masuk')->sum('jumlah')) }}</td><td class="num">{{ rp($entries->where('tipe', 'keluar')->sum('jumlah')) }}</td><td colspan="2"></td></tr></tfoot>
    </table></div>
</div>
@endsection
