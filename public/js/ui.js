/* Perilaku umum halaman (tanpa atribut onclick inline, agar Content-Security-Policy bisa ketat). */
(function () {
    // Format input uang otomatis: 1500000 -> 1.500.000
    document.querySelectorAll('input[data-rupiah]').forEach(function (el) {
        var fmt = function () { var d = el.value.replace(/\D/g, ''); el.value = d ? Number(d).toLocaleString('id-ID') : ''; };
        el.addEventListener('input', fmt); fmt();
    });
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
    });
    document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
        s.addEventListener('change', function () { s.form.submit(); });
    });
    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-print],[data-copy],[data-toggle-side]');
        var side = document.getElementById('side');
        if (t && t.hasAttribute('data-print')) { e.preventDefault(); window.print(); return; }
        if (t && t.hasAttribute('data-copy')) {
            if (navigator.clipboard) navigator.clipboard.writeText(t.getAttribute('data-copy'));
            t.textContent = 'Tersalin ✔'; return;
        }
        if (t && t.hasAttribute('data-toggle-side') && side) { side.classList.toggle('open'); return; }
        if (side && side.classList.contains('open') && !side.contains(e.target)) side.classList.remove('open');
    });
})();
