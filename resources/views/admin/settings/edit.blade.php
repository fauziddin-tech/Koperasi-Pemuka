@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
<div class="page-head"><h1>Pengaturan Koperasi</h1></div>
<form method="post" action="{{ route('admin.settings.update') }}" class="stack" enctype="multipart/form-data">
    @csrf @method('put')
    <div class="card">
        <h2>Identitas</h2>
        <div class="grid g2">
            <div class="field"><label>Nama Koperasi</label><input type="text" name="nama_koperasi" value="{{ old('nama_koperasi', $values['nama_koperasi']) }}" required></div>
            <div class="field"><label>No. WhatsApp Pengurus</label><input type="text" name="no_wa_koperasi" value="{{ old('no_wa_koperasi', $values['no_wa_koperasi']) }}" placeholder="08xxxxxxxxxx"><div class="hint">Ditampilkan di portal anggota untuk konfirmasi.</div></div>
        </div>
        <div class="field" style="margin-top:12px"><label>Alamat / Sekretariat</label><input type="text" name="alamat_koperasi" value="{{ old('alamat_koperasi', $values['alamat_koperasi']) }}"><div class="hint">Juga tampil di bagian bawah kartu anggota.</div></div>
        <div class="field" style="margin-top:12px">
            <label>Logo Koperasi</label>
            <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
                <div style="width:72px;height:72px;border:1px dashed var(--line);border-radius:12px;display:grid;place-items:center;background:#fff;padding:6px;flex:none">
                    @if ($logo = logo_url())<img id="logo-preview" src="{{ $logo }}" alt="Logo" style="max-width:100%;max-height:100%;object-fit:contain">@else<img id="logo-preview" alt="" style="max-width:100%;max-height:100%;object-fit:contain;display:none"><span id="logo-empty" style="font-size:30px">🤝</span>@endif
                </div>
                <div style="flex:1;min-width:220px">
                    <input type="file" name="logo" id="logo-input" accept="image/png,image/jpeg,image/webp">
                    <div class="hint">PNG / JPG / WEBP, maks. 512 KB. Sebaiknya persegi dengan latar putih atau transparan. Tampil di kartu anggota, menu, halaman login, dan ikon tab browser.</div>
                    @if (logo_url())<label class="check" style="margin-top:6px"><input type="checkbox" name="hapus_logo" value="1"> Hapus logo (kembali ke ikon 🤝)</label>@endif
                </div>
            </div>
        </div>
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
@push('scripts')
<script>
document.getElementById('logo-input').addEventListener('change', function (e) {
    var f = e.target.files[0], img = document.getElementById('logo-preview'), empty = document.getElementById('logo-empty');
    if (!f) return;
    if (f.size > 512 * 1024) { alert('Ukuran logo maksimal 512 KB.'); e.target.value = ''; return; }
    img.src = URL.createObjectURL(f); img.style.display = ''; if (empty) empty.style.display = 'none';
});
</script>
@endpush
@endsection
