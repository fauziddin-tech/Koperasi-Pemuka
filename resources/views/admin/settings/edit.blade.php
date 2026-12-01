@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
<div class="page-head"><h1>Pengaturan Koperasi</h1></div>
<form method="post" action="{{ route('admin.settings.update') }}" class="stack">
    @csrf @method('put')
    <div class="card">
        <h2>Identitas</h2>
        <div class="grid g2">
            <div class="field"><label>Nama Koperasi</label><input type="text" name="nama_koperasi" value="{{ old('nama_koperasi', $values['nama_koperasi']) }}" required></div>
            <div class="field"><label>No. WhatsApp Pengurus</label><input type="text" name="no_wa_koperasi" value="{{ old('no_wa_koperasi', $values['no_wa_koperasi']) }}" placeholder="08xxxxxxxxxx"><div class="hint">Ditampilkan di portal anggota untuk konfirmasi.</div></div>
        </div>
        <div class="field" style="margin-top:12px"><label>Alamat / Sekretariat</label><input type="text" name="alamat_koperasi" value="{{ old('alamat_koperasi', $values['alamat_koperasi']) }}"></div>
    </div>
    <div class="card">
        <h2>Simpanan</h2>
        <div class="grid g2">
            <div class="field"><label>Simpanan Pokok (sekali saat masuk)</label><input type="text" name="simpanan_pokok" value="{{ old('simpanan_pokok', $values['simpanan_pokok']) }}" data-rupiah required></div>
            <div class="field"><label>Simpanan Wajib (per bulan)</label><input type="text" name="simpanan_wajib" value="{{ old('simpanan_wajib', $values['simpanan_wajib']) }}" data-rupiah required></div>
        </div>
    </div>
    <div class="card">
        <h2>Pinjaman</h2>
        <div class="grid g4">
            <div class="field"><label>Bunga flat (%/bulan)</label><input type="number" step="0.01" name="bunga_pinjaman" value="{{ old('bunga_pinjaman', $values['bunga_pinjaman']) }}" required></div>
            <div class="field"><label>Biaya admin (%)</label><input type="number" step="0.01" name="biaya_admin_persen" value="{{ old('biaya_admin_persen', $values['biaya_admin_persen']) }}" required></div>
            <div class="field"><label>Tenor maksimal (bulan)</label><input type="number" name="maks_tenor" value="{{ old('maks_tenor', $values['maks_tenor']) }}" required></div>
            <div class="field"><label>Plafon maksimal (Rp)</label><input type="text" name="maks_pinjaman" value="{{ old('maks_pinjaman', $values['maks_pinjaman']) }}" data-rupiah required></div>
        </div>
        <div class="hint">Perubahan bunga hanya berlaku untuk pinjaman baru.</div>
    </div>
    <div class="card">
        <h2>Pembagian SHU (default)</h2>
        <div class="grid g4">
            <div class="field"><label>Jasa Modal (%)</label><input type="number" step="0.01" name="shu_jasa_modal" value="{{ old('shu_jasa_modal', $values['shu_jasa_modal']) }}" required></div>
            <div class="field"><label>Jasa Usaha (%)</label><input type="number" step="0.01" name="shu_jasa_usaha" value="{{ old('shu_jasa_usaha', $values['shu_jasa_usaha']) }}" required></div>
            <div class="field"><label>Dana Cadangan (%)</label><input type="number" step="0.01" name="shu_cadangan" value="{{ old('shu_cadangan', $values['shu_cadangan']) }}" required></div>
            <div class="field"><label>Pengurus/sosial/dll (%)</label><input type="number" step="0.01" name="shu_lainnya" value="{{ old('shu_lainnya', $values['shu_lainnya']) }}" required></div>
        </div>
        <div class="hint">Total harus 100%.</div>
    </div>
    <div><button class="btn primary">Simpan Pengaturan</button></div>
</form>
@endsection
