@extends('layouts.app')
@section('title', $asset->nama)
@section('content')
<div class="page-head">
    <div><h1>{{ $asset->nama }}</h1><small>{{ $asset->kode }} · {{ $asset->kategoriLabel() }} · {{ $asset->jumlah }} {{ $asset->satuan }}
        · <span class="badge {{ $asset->status === 'aktif' ? 'ok' : 'keluar' }}">{{ $asset->status === 'aktif' ? 'Dimiliki' : 'Sudah dilepas' }}</span></small></div>
    <div class="actions no-print">
        <a class="btn" href="{{ route('admin.assets.edit', $asset) }}">Ubah</a>
        @if (auth()->user()->isAdmin())
            <form method="post" action="{{ route('admin.assets.destroy', $asset) }}" data-confirm="Hapus data inventaris ini? Gunakan hanya untuk salah input. Barang yang dijual/rusak sebaiknya 'Dilepas'.">@csrf @method('delete')<button class="btn danger">Hapus</button></form>
        @endif
    </div>
</div>
<div class="grid g4" style="margin-bottom:18px">
    <div class="stat"><div class="label">Harga perolehan</div><div class="value">{{ rp($asset->harga_perolehan) }}</div><div class="sub">{{ tgl($asset->tanggal_perolehan) }}</div></div>
    <div class="stat"><div class="label">Penyusutan / bulan</div><div class="value">{{ $asset->disusutkan() ? rp(intdiv($asset->harga_perolehan - $asset->nilai_residu, $asset->umur_bulan)) : '-' }}</div><div class="sub">{{ $asset->umurTahun() }}</div></div>
    <div class="stat"><div class="label">Akumulasi penyusutan</div><div class="value">{{ rp($asset->akumulasiPada($today)) }}</div></div>
    <div class="stat brand"><div class="label">Nilai buku {{ $asset->status === 'aktif' ? 'hari ini' : 'saat dilepas' }}</div><div class="value">{{ rp($asset->status === 'aktif' ? $asset->nilaiBukuPada($today) : $asset->nilaiBukuPada($asset->tanggal_dilepas->toDateString())) }}</div></div>
</div>
<div class="grid g2">
    <div class="card">
        <h2>Detail</h2>
        <dl class="kv">
            <dt>Sumber</dt><dd>{{ \App\Models\Asset::SUMBER[$asset->sumber] }}</dd>
            <dt>Kondisi</dt><dd>{{ \App\Models\Asset::KONDISI[$asset->kondisi] }}</dd>
            <dt>Lokasi</dt><dd>{{ $asset->lokasi ?: '-' }}</dd>
            <dt>Nilai sisa</dt><dd>{{ rp($asset->nilai_residu) }}</dd>
            @if ($asset->status === 'dilepas')
                <dt>Dilepas</dt><dd>{{ \App\Models\Asset::CARA_DILEPAS[$asset->cara_dilepas] ?? '-' }}, {{ tgl($asset->tanggal_dilepas) }}</dd>
                <dt>Nilai jual</dt><dd>{{ rp($asset->nilai_jual) }}</dd>
                @php($laba = $asset->labaPelepasan())
                <dt>{{ $laba >= 0 ? 'Laba' : 'Rugi' }} pelepasan</dt><dd>{{ rp(abs($laba)) }}</dd>
            @endif
            <dt>Keterangan</dt><dd style="white-space:pre-line">{{ $asset->keterangan ?: '-' }}</dd>
        </dl>
    </div>
    @if ($asset->status === 'aktif')
    <div class="card no-print">
        <h2>Lepas Inventaris</h2>
        <p class="muted">Gunakan bila barang dijual, rusak tak terpakai, hilang, atau dihibahkan. Penyusutan berhenti dan laba/rugi tercatat di hasil usaha.</p>
        <form method="post" action="{{ route('admin.assets.dispose', $asset) }}" class="stack" data-confirm="Lepas inventaris ini?">
            @csrf
            <div class="grid g2">
                <div class="field"><label>Cara</label><select name="cara_dilepas" id="cara">@foreach (\App\Models\Asset::CARA_DILEPAS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div class="field"><label>Tanggal</label><input type="date" name="tanggal_dilepas" value="{{ today()->toDateString() }}" min="{{ $asset->tanggal_perolehan->toDateString() }}" max="{{ today()->toDateString() }}" required></div>
            </div>
            <div id="nilai-wrap" class="grid g2">
                <div class="field"><label>Nilai jual (Rp)</label><input type="text" name="nilai_jual" value="0" data-rupiah inputmode="numeric"><div class="hint">Uang hasil penjualan otomatis masuk kas.</div></div>
                @include('partials.kas-select', ['name' => 'kas_jual_id', 'label' => 'Uang diterima di'])
            </div>
            <div class="field"><label>Catatan</label><input type="text" name="catatan" maxlength="255"></div>
            <div><button class="btn danger">Lepas Inventaris</button></div>
        </form>
    </div>
    @endif
</div>
@if ($jadwal)
<div class="card">
    <h2>Jadwal Penyusutan (garis lurus)</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Tahun</th><th class="num">Penyusutan</th><th class="num">Akumulasi 31 Des</th><th class="num">Nilai Buku 31 Des</th></tr></thead>
        <tbody>@foreach ($jadwal as $j)<tr @if ((string) $j['tahun'] === today()->format('Y')) style="font-weight:700" @endif><td>{{ $j['tahun'] }}</td><td class="num">{{ rp($j['penyusutan']) }}</td><td class="num">{{ rp($j['akumulasi']) }}</td><td class="num">{{ rp($j['nilai_buku']) }}</td></tr>@endforeach</tbody>
    </table></div>
</div>
@endif
@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function () { var c = document.getElementById('cara'), w = document.getElementById('nilai-wrap'); if (!c) return;
  var f = function () { w.style.display = c.value === 'dijual' ? '' : 'none'; }; c.addEventListener('change', f); f(); })();
</script>
@endpush
@endsection
