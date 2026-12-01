{{-- Simulasi angsuran (flat) yang diperbarui langsung saat isian berubah. Butuh input #pokok, #tenor, #bunga, #admin --}}
<div class="card" style="background:var(--brand-soft);border-color:transparent">
    <h3>Simulasi Angsuran (bunga flat)</h3>
    <dl class="kv">
        <dt>Angsuran per bulan</dt><dd><strong id="s-angsuran">-</strong></dd>
        <dt>Pokok / bulan</dt><dd id="s-pokok">-</dd>
        <dt>Bunga / bulan</dt><dd id="s-bunga">-</dd>
        <dt>Total dikembalikan</dt><dd id="s-total">-</dd>
        <dt>Biaya admin</dt><dd id="s-admin">-</dd>
        <dt>Dana diterima</dt><dd><strong id="s-terima">-</strong></dd>
    </dl>
</div>
@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var num = function (el) { return el ? Number(String(el.value).replace(/\D/g, '')) || 0 : 0; };
    var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
    var adminPersen = {{ $adminPersen }};
    function hitung() {
        var p = num($('pokok')), t = Number($('tenor').value) || 0, b = parseFloat(String($('bunga').value).replace(',', '.')) || 0;
        var adm = $('admin') && $('admin').value.trim() !== '' ? num($('admin')) : Math.round(p * adminPersen / 100);
        if (!p || !t) { return; }
        var pb = Math.floor(p / t), bb = Math.round(p * b / 100);
        $('s-angsuran').textContent = rp(pb + bb); $('s-pokok').textContent = rp(pb); $('s-bunga').textContent = rp(bb);
        $('s-total').textContent = rp(p + bb * t); $('s-admin').textContent = rp(adm); $('s-terima').textContent = rp(p - adm);
    }
    ['pokok', 'tenor', 'bunga', 'admin'].forEach(function (id) { $(id) && $(id).addEventListener('input', hitung); });
    hitung();
})();
</script>
@endpush
