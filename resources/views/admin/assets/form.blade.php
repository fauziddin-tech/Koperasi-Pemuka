@extends('layouts.app')
@section('title', $asset->exists ? 'Ubah Inventaris' : 'Tambah Inventaris')
@section('content')
<div class="page-head"><h1>{{ $asset->exists ? 'Ubah Inventaris' : 'Tambah Inventaris' }}</h1></div>
@if ($asset->exists)
    <div class="alert warn">Mengubah tanggal, harga, atau sumber perolehan akan mengubah perhitungan kas, penyusutan, dan laporan periode lalu. Ubah hanya untuk memperbaiki salah catat.</div>
@endif
<div class="card" style="max-width:820px">
    <form method="post" action="{{ $asset->exists ? route('admin.assets.update', $asset) : route('admin.assets.store') }}" class="stack">
        @csrf @if ($asset->exists) @method('put') @endif
        <div class="grid g3">
            <div class="field"><label>Kode</label><input type="text" name="kode" value="{{ old('kode', $asset->kode) }}" required maxlength="20"></div>
            <div class="field" style="grid-column: span 2"><label>Nama barang</label><input type="text" name="nama" value="{{ old('nama', $asset->nama) }}" required maxlength="255" placeholder="mis. Lemari arsip besi 4 laci"></div>
        </div>
        <div class="grid g3">
            <div class="field"><label>Kategori</label><select name="kategori" id="kategori">@foreach (\App\Models\Asset::KATEGORI as $k => $v)<option value="{{ $k }}" data-umur="{{ \App\Models\Asset::UMUR_DEFAULT[$k] }}" @selected(old('kategori', $asset->kategori) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div class="field"><label>Jumlah</label><input type="number" name="jumlah" value="{{ old('jumlah', $asset->jumlah) }}" min="1" required></div>
            <div class="field"><label>Satuan</label><input type="text" name="satuan" value="{{ old('satuan', $asset->satuan) }}" maxlength="20" required placeholder="unit / buah / set"></div>
        </div>
        <div class="grid g3">
            <div class="field"><label>Tanggal perolehan</label><input type="date" name="tanggal_perolehan" value="{{ old('tanggal_perolehan', optional($asset->tanggal_perolehan)->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
            <div class="field"><label>Harga perolehan total (Rp)</label><input type="text" name="harga_perolehan" value="{{ old('harga_perolehan', $asset->harga_perolehan) }}" data-rupiah inputmode="numeric" required><div class="hint">Untuk hibah: taksiran nilai wajar barang.</div></div>
            <div class="field"><label>Sumber</label><select name="sumber">@foreach (\App\Models\Asset::SUMBER as $k => $v)<option value="{{ $k }}" @selected(old('sumber', $asset->sumber) === $k)>{{ $v }}</option>@endforeach</select>
                <div class="hint">"Dibeli" otomatis mengurangi saldo kas pada tanggal perolehan.</div></div>
        </div>
        <div class="grid g3">
            <div class="field"><label>Umur ekonomis (tahun)</label><input type="number" name="umur_tahun" id="umur" value="{{ old('umur_tahun', $asset->umur_bulan / 12) }}" min="0" max="50" step="0.5" required><div class="hint">0 = tidak disusutkan (mis. tanah).</div></div>
            <div class="field"><label>Nilai sisa di akhir umur (Rp)</label><input type="text" name="nilai_residu" value="{{ old('nilai_residu', $asset->nilai_residu) }}" data-rupiah inputmode="numeric"><div class="hint">Biasanya 0.</div></div>
            <div class="field"><label>Kondisi</label><select name="kondisi">@foreach (\App\Models\Asset::KONDISI as $k => $v)<option value="{{ $k }}" @selected(old('kondisi', $asset->kondisi) === $k)>{{ $v }}</option>@endforeach</select></div>
        </div>
        <div id="kas-beli-wrap">@include('partials.kas-select', ['name' => 'kas_beli_id', 'label' => 'Dibayar dari (bila dibeli)', 'selected' => $asset->kas_beli_id])</div>
        <div class="field"><label>Lokasi / pemegang</label><input type="text" name="lokasi" value="{{ old('lokasi', $asset->lokasi) }}" maxlength="255" placeholder="mis. Sekretariat Pos RW / dipegang Bendahara"></div>
        <div class="field"><label>Keterangan <small>(opsional)</small></label><textarea name="keterangan" rows="2">{{ old('keterangan', $asset->keterangan) }}</textarea></div>
        <div class="actions"><button class="btn primary">Simpan</button><a class="btn" href="{{ $asset->exists ? route('admin.assets.show', $asset) : route('admin.assets.index') }}">Batal</a></div>
    </form>
</div>
@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function () { var s = document.querySelector('select[name=sumber]'), w = document.getElementById('kas-beli-wrap');
  var f = function () { w.style.display = s.value === 'beli' ? '' : 'none'; }; s.addEventListener('change', f); f(); })();
document.getElementById('kategori').addEventListener('change', function (e) {
    var o = e.target.selectedOptions[0]; document.getElementById('umur').value = o.dataset.umur;
});
</script>
@endpush
@endsection
