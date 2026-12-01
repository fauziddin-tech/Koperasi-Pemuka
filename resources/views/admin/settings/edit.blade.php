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
        <h2>Tanda Tangan di Kartu Anggota</h2>
        <div class="grid g2">
            <div class="field"><label>Nama penanda tangan</label><input type="text" name="nama_ketua" value="{{ old('nama_ketua', $values['nama_ketua']) }}" maxlength="100" placeholder="mis. H. Ahmad Fauzi, S.E."></div>
            <div class="field"><label>Jabatan</label><input type="text" name="jabatan_ttd" value="{{ old('jabatan_ttd', $values['jabatan_ttd']) }}" maxlength="50" placeholder="Ketua"></div>
        </div>
        <div class="field" style="margin-top:12px">
            <label>Tanda tangan</label>
            <div class="ttd-current">
                @if ($ttd = ttd_url())<img src="{{ $ttd }}" alt="Tanda tangan saat ini">@else<span class="muted">Belum ada tanda tangan.</span>@endif
            </div>
            <div class="tabs" style="margin:10px 0 8px">
                <a href="#" class="on" data-ttd-tab="gambar">✍️ Gambar di layar</a>
                <a href="#" data-ttd-tab="unggah">⬆ Unggah gambar</a>
            </div>
            <div data-ttd-pane="gambar">
                <canvas id="ttd-pad" class="ttd-pad" width="900" height="300" aria-label="Area tanda tangan"></canvas>
                <input type="hidden" name="ttd_gambar" id="ttd-gambar">
                <div class="actions" style="margin-top:6px"><button type="button" class="btn sm" id="ttd-clear">Ulangi</button><span class="hint">Tanda tangani di kotak dengan jari (HP/tablet) atau mouse, lalu klik Simpan Pengaturan.</span></div>
            </div>
            <div data-ttd-pane="unggah" style="display:none">
                <input type="file" name="ttd" accept="image/png,image/jpeg,image/webp">
                <div class="hint">PNG transparan paling bagus. Hasil scan/foto di kertas putih juga bisa (maks. 256 KB).</div>
            </div>
            @if (ttd_url())<label class="check" style="margin-top:8px"><input type="checkbox" name="hapus_ttd" value="1"> Hapus tanda tangan dari kartu</label>@endif
        </div>
    </div>
    <div class="card">
        <h2>Rekening Bank Koperasi</h2>
        <p class="muted" style="margin-top:-6px">Ditampilkan kepada anggota saat membayar angsuran via transfer. Kosongkan baris yang tidak dipakai.</p>
        @php($rek = array_pad(\App\Models\PaymentConfirmation::rekeningKoperasi(), 3, ['bank' => '', 'nomor' => '', 'nama' => '']))
        @foreach ($rek as $i => $r)
            <div class="grid g3" style="margin-bottom:8px">
                <div class="field"><label>Bank / e-wallet {{ $i + 1 }}</label><input type="text" name="rekening[{{ $i }}][bank]" value="{{ old("rekening.$i.bank", $r['bank']) }}" placeholder="mis. BRI"></div>
                <div class="field"><label>Nomor rekening</label><input type="text" name="rekening[{{ $i }}][nomor]" value="{{ old("rekening.$i.nomor", $r['nomor']) }}" inputmode="numeric" placeholder="0123-01-000123-56-7"></div>
                <div class="field"><label>Atas nama</label><input type="text" name="rekening[{{ $i }}][nama]" value="{{ old("rekening.$i.nama", $r['nama']) }}" placeholder="Koperasi Warga Pemuka"></div>
            </div>
        @endforeach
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
(function () {
    // Tab gambar / unggah
    document.querySelectorAll('[data-ttd-tab]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelectorAll('[data-ttd-tab]').forEach(function (x) { x.classList.toggle('on', x === a); });
            document.querySelectorAll('[data-ttd-pane]').forEach(function (p) { p.style.display = p.dataset.ttdPane === a.dataset.ttdTab ? '' : 'none'; });
        });
    });
    // Pad tanda tangan
    var c = document.getElementById('ttd-pad'), ctx = c.getContext('2d'), out = document.getElementById('ttd-gambar');
    var drawing = false, dirty = false, last = null;
    ctx.lineWidth = 7; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#0d2a6b';
    var pos = function (e) { var r = c.getBoundingClientRect(); return { x: (e.clientX - r.left) * c.width / r.width, y: (e.clientY - r.top) * c.height / r.height }; };
    c.addEventListener('pointerdown', function (e) { drawing = true; last = pos(e); c.setPointerCapture(e.pointerId); ctx.beginPath(); ctx.arc(last.x, last.y, 2.2, 0, 7); ctx.fillStyle = ctx.strokeStyle; ctx.fill(); dirty = true; });
    c.addEventListener('pointermove', function (e) { if (!drawing) return; var p = pos(e); ctx.beginPath(); ctx.moveTo(last.x, last.y); ctx.lineTo(p.x, p.y); ctx.stroke(); last = p; dirty = true; });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (ev) { c.addEventListener(ev, function () { drawing = false; }); });
    document.getElementById('ttd-clear').addEventListener('click', function () { ctx.clearRect(0, 0, c.width, c.height); dirty = false; out.value = ''; });
    // Saat simpan: potong ke area goresan, kirim sebagai PNG transparan
    c.closest('form').addEventListener('submit', function () {
        if (!dirty) { out.value = ''; return; }
        var d = ctx.getImageData(0, 0, c.width, c.height).data, x0 = c.width, y0 = c.height, x1 = 0, y1 = 0;
        for (var y = 0; y < c.height; y++) for (var x = 0; x < c.width; x++) if (d[(y * c.width + x) * 4 + 3]) { if (x < x0) x0 = x; if (x > x1) x1 = x; if (y < y0) y0 = y; if (y > y1) y1 = y; }
        if (x1 <= x0) { out.value = ''; return; }
        var pad = 8; x0 = Math.max(0, x0 - pad); y0 = Math.max(0, y0 - pad); x1 = Math.min(c.width, x1 + pad); y1 = Math.min(c.height, y1 + pad);
        var t = document.createElement('canvas'); t.width = x1 - x0; t.height = y1 - y0;
        t.getContext('2d').drawImage(c, x0, y0, t.width, t.height, 0, 0, t.width, t.height);
        out.value = t.toDataURL('image/png');
    });
})();
</script>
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
