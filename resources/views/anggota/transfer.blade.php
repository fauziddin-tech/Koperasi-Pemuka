@extends('layouts.app')
@section('title', 'Bayar via Transfer')
@section('content')
<div class="page-head"><div><h1>Bayar Angsuran via Transfer</h1><small>Pinjaman {{ $loan->no_pinjaman }} · sisa tagihan {{ rp($loan->sisaTagihan()) }}</small></div>
    <a class="btn" href="{{ route('anggota.pinjaman.show', $loan) }}">Kembali</a></div>

@if ($loan->status !== 'aktif')
    <div class="alert warn">Pinjaman ini tidak memiliki tagihan berjalan.</div>
@elseif ($menunggu)
    <div class="alert warn">Konfirmasi transfer Anda tanggal {{ tgl($menunggu->tanggal_transfer) }} sebesar {{ rp($menunggu->jumlah_transfer) }} masih <strong>menunggu pengecekan</strong> pengurus. Silakan tunggu sebelum mengirim konfirmasi baru.</div>
@elseif (! $rekening)
    <div class="alert warn">Rekening koperasi belum diatur oleh pengurus. Silakan bayar tunai ke bendahara.</div>
@else
<div class="grid g2">
    <div class="card">
        <h2>1. Transfer ke rekening koperasi</h2>
        @foreach ($rekening as $r)
            <div style="border:1px solid var(--line);border-radius:10px;padding:12px 14px;margin-bottom:10px">
                <div class="muted" style="font-size:13px">{{ $r['bank'] }}</div>
                <div style="font-size:1.25rem;font-weight:700;letter-spacing:.04em;font-variant-numeric:tabular-nums">{{ $r['nomor'] }}
                    <button type="button" class="btn sm" onclick="navigator.clipboard && navigator.clipboard.writeText('{{ preg_replace('/\D/', '', $r['nomor']) }}'); this.textContent='Tersalin ✔'">Salin</button></div>
                @if ($r['nama'])<div>a.n. <strong>{{ $r['nama'] }}</strong></div>@endif
            </div>
        @endforeach
        <div class="stat brand" style="margin-top:12px"><div class="label">Jumlah yang ditransfer</div><div class="value" id="total-view">{{ rp($pilihan[1]['total']) }}</div><div class="sub" id="total-sub">angsuran ke-{{ $pilihan[1]['sampai'] }}, jatuh tempo {{ tgl($pilihan[1]['jatuh_tempo']) }}</div></div>
        <p class="muted" style="font-size:13px">Denda keterlambatan (bila ada) akan dikonfirmasi pengurus.</p>
    </div>
    <div class="card">
        <h2>2. Kirim bukti transfer</h2>
        <form method="post" action="{{ route('anggota.transfer.store', $loan) }}" enctype="multipart/form-data" class="stack" id="tf-form">
            @csrf
            <div class="field"><label>Bayar berapa angsuran</label>
                <select name="jumlah_angsuran" id="jml">@foreach ($pilihan as $n => $p)<option value="{{ $n }}" data-total="{{ $p['total'] }}" data-sub="s.d. angsuran ke-{{ $p['sampai'] }}" @selected(old('jumlah_angsuran') == $n)>{{ $n }} angsuran — {{ rp($p['total']) }}{{ $n === count($pilihan) ? ' (lunas)' : '' }}</option>@endforeach</select></div>
            <div class="field"><label>Rekening tujuan</label>
                <select name="rekening_tujuan" required>@foreach ($rekening as $r)@php($lbl = \App\Models\PaymentConfirmation::rekeningLabel($r))<option value="{{ $lbl }}" @selected(old('rekening_tujuan') === $lbl)>{{ $lbl }}</option>@endforeach</select></div>
            <div class="grid g2">
                <div class="field"><label>Tanggal transfer</label><input type="date" name="tanggal_transfer" value="{{ old('tanggal_transfer', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
                <div class="field"><label>Jumlah ditransfer (Rp)</label><input type="text" name="jumlah_transfer" id="jumlah" value="{{ old('jumlah_transfer', $pilihan[1]['total']) }}" data-rupiah inputmode="numeric" required></div>
            </div>
            <div class="grid g2">
                <div class="field"><label>Dari bank / e-wallet</label><input type="text" name="bank_pengirim" value="{{ old('bank_pengirim') }}" placeholder="mis. BCA / DANA" required maxlength="60"></div>
                <div class="field"><label>Nama pemilik rekening pengirim</label><input type="text" name="nama_pengirim" value="{{ old('nama_pengirim', $member->nama) }}" required maxlength="100"></div>
            </div>
            <div class="field"><label>Foto / screenshot bukti transfer</label><input type="file" name="bukti" id="bukti" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                <div class="hint">JPG/PNG/WEBP atau PDF, maks. 5 MB. Pastikan nominal, tanggal, dan rekening tujuan terlihat jelas.</div>
                <img id="bukti-preview" alt="" style="display:none;max-width:100%;max-height:260px;margin-top:8px;border-radius:8px;border:1px solid var(--line)"></div>
            <div class="field"><label>Catatan <small>(opsional)</small></label><input type="text" name="catatan" value="{{ old('catatan') }}" maxlength="500"></div>
            <div><button class="btn primary">Kirim Konfirmasi</button></div>
        </form>
    </div>
</div>
@push('scripts')
<script>
(function () {
    var sel = document.getElementById('jml'), view = document.getElementById('total-view'), sub = document.getElementById('total-sub'), jml = document.getElementById('jumlah');
    var fmt = function (n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); };
    sel.addEventListener('change', function () { var o = sel.selectedOptions[0]; view.textContent = fmt(o.dataset.total); sub.textContent = o.dataset.sub; jml.value = Number(o.dataset.total).toLocaleString('id-ID'); });
    // Perkecil foto bukti di browser (maks. 1600 px) agar cepat terkirim
    var input = document.getElementById('bukti'), prev = document.getElementById('bukti-preview');
    input.addEventListener('change', function () {
        var f = input.files[0]; if (!f || !/^image\//.test(f.type) || !window.DataTransfer) { prev.style.display = 'none'; return; }
        var im = new Image(); im.onload = function () {
            var s = Math.min(1, 1600 / Math.max(im.naturalWidth, im.naturalHeight)), c = document.createElement('canvas');
            c.width = Math.round(im.naturalWidth * s); c.height = Math.round(im.naturalHeight * s);
            var ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height); ctx.drawImage(im, 0, 0, c.width, c.height);
            c.toBlob(function (b) { if (!b) return; var dt = new DataTransfer(); dt.items.add(new File([b], 'bukti.jpg', { type: 'image/jpeg' })); input.files = dt.files; prev.src = URL.createObjectURL(b); prev.style.display = ''; }, 'image/jpeg', 0.85);
        }; im.src = URL.createObjectURL(f);
    });
})();
</script>
@endpush
@endif
@endsection
