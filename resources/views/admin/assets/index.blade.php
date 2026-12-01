@extends('layouts.app')
@section('title', 'Inventaris')
@section('content')
<div class="page-head">
    <div><h1>Inventaris Koperasi</h1><small>Daftar aset/barang milik koperasi beserta nilai buku per {{ tgl($today, 'd F Y') }}.</small></div>
    <div class="actions no-print">
        <button class="btn" data-print><x-icon name="printer" /> Cetak Daftar</button>
        <a class="btn primary" href="{{ route('admin.assets.create') }}">+ Tambah Inventaris</a>
    </div>
</div>
@php($totHarga = $assets->where('status', 'aktif')->sum('harga_perolehan'))
@php($totBuku = $assets->where('status', 'aktif')->sum(fn ($a) => $a->nilaiBukuPada($today)))
<div class="grid g3" style="margin-bottom:18px">
    <div class="stat"><div class="label">Jumlah item (dimiliki)</div><div class="value">{{ $assets->where('status', 'aktif')->count() }}</div></div>
    <div class="stat"><div class="label">Total harga perolehan</div><div class="value">{{ rp($totHarga) }}</div></div>
    <div class="stat brand"><div class="label">Total nilai buku</div><div class="value">{{ rp($totBuku) }}</div><div class="sub">setelah penyusutan {{ rp($totHarga - $totBuku) }}</div></div>
</div>
<div class="card">
    <form class="filters no-print" method="get">
        <div class="field" style="flex:1"><label>Cari</label><input type="search" name="q" value="{{ $q }}" placeholder="Nama, kode, lokasi"></div>
        <div class="field"><label>Kategori</label><select name="kategori"><option value="">Semua</option>@foreach (\App\Models\Asset::KATEGORI as $k => $v)<option value="{{ $k }}" @selected($kategori === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="field"><label>Status</label><select name="status">@foreach (['aktif' => 'Dimiliki', 'dilepas' => 'Sudah dilepas', 'semua' => 'Semua'] as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach</select></div>
        <button class="btn">Tampilkan</button>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Jml</th><th>Perolehan</th><th class="num">Harga</th><th class="num">Nilai Buku</th><th>Kondisi</th><th>Lokasi</th></tr></thead>
        <tbody>
        @forelse ($assets as $a)
            <tr>
                <td><a href="{{ route('admin.assets.show', $a) }}">{{ $a->kode }}</a></td>
                <td><strong>{{ $a->nama }}</strong>@if ($a->status === 'dilepas')<br><span class="badge keluar">{{ \App\Models\Asset::CARA_DILEPAS[$a->cara_dilepas] ?? 'Dilepas' }} {{ tgl($a->tanggal_dilepas) }}</span>@endif</td>
                <td>{{ $a->kategoriLabel() }}</td>
                <td>{{ $a->jumlah }} {{ $a->satuan }}</td>
                <td>{{ tgl($a->tanggal_perolehan) }}<br><small>{{ $a->sumber === 'beli' ? 'Beli' : ($a->sumber === 'hibah' ? 'Hibah' : 'Aset awal') }}</small></td>
                <td class="num">{{ rp($a->harga_perolehan) }}</td>
                <td class="num">{{ $a->status === 'aktif' ? rp($a->nilaiBukuPada($today)) : '-' }}</td>
                <td><span class="badge {{ $a->kondisi === 'baik' ? 'ok' : ($a->kondisi === 'rusak_ringan' ? 'warn' : 'bad') }}">{{ \App\Models\Asset::KONDISI[$a->kondisi] }}</span></td>
                <td>{{ $a->lokasi ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="empty">Belum ada inventaris. Catat barang milik koperasi seperti lemari arsip, komputer, printer, brankas, tenda, dll.</td></tr>
        @endforelse
        </tbody>
        @if ($assets->isNotEmpty())
            <tfoot><tr><td colspan="5">Total (dimiliki)</td><td class="num">{{ rp($totHarga) }}</td><td class="num">{{ rp($totBuku) }}</td><td colspan="2"></td></tr></tfoot>
        @endif
    </table></div>
</div>
@endsection
