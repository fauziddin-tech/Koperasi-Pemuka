{{-- Kelola foto anggota. Foto diperkecil & dipotong 3:4 di browser sebelum dikirim. --}}
@php($fotoUrl = $member->fotoUrl())
<div class="foto-box">
    <div class="foto-frame">
        @if ($fotoUrl)<img src="{{ $fotoUrl }}" alt="Foto {{ $member->nama }}" class="foto-preview">@else<span class="foto-initial">{{ $member->inisial() }}</span><img alt="" class="foto-preview" style="display:none">@endif
    </div>
    <div style="flex:1;min-width:200px">
        <form method="post" action="{{ route('foto.store', $member) }}" enctype="multipart/form-data" class="foto-form stack" style="gap:8px">
            @csrf
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" capture="user" required>
            <div class="hint">Foto wajah tampak depan, latar polos. Otomatis dipotong 3:4 dan diperkecil.</div>
            <div class="actions"><button class="btn primary sm">Simpan Foto</button></div>
        </form>
        @if ($fotoUrl)
            <form method="post" action="{{ route('foto.destroy', $member) }}" data-confirm="Hapus foto ini?" style="margin-top:6px">
                @csrf @method('delete')<button class="btn link danger sm">Hapus foto</button>
            </form>
        @endif
    </div>
</div>
@once
@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function () {
    document.querySelectorAll('.foto-form').forEach(function (form) {
        var input = form.querySelector('input[type=file]');
        var box = form.closest('.foto-box'), img = box.querySelector('.foto-preview'), ini = box.querySelector('.foto-initial');
        input.addEventListener('change', function () {
            var f = input.files[0];
            if (!f || !window.FileReader || !window.DataTransfer) return;
            var reader = new FileReader();
            reader.onload = function () {
                var im = new Image();
                im.onload = function () {
                    var w = im.naturalWidth, h = im.naturalHeight, cw = w, ch = h;
                    if (w / h > 3 / 4) { cw = Math.round(h * 3 / 4); } else { ch = Math.round(w * 4 / 3); }
                    var tw = Math.min(600, cw), th = Math.round(tw * 4 / 3);
                    var c = document.createElement('canvas'); c.width = tw; c.height = th;
                    var ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, tw, th);
                    ctx.drawImage(im, (w - cw) / 2, (h - ch) / 2, cw, ch, 0, 0, tw, th);
                    c.toBlob(function (blob) {
                        if (!blob) return;
                        var dt = new DataTransfer();
                        dt.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
                        input.files = dt.files;
                        img.src = URL.createObjectURL(blob); img.style.display = ''; if (ini) ini.style.display = 'none';
                    }, 'image/jpeg', 0.85);
                };
                im.src = reader.result;
            };
            reader.readAsDataURL(f);
        });
    });
})();
</script>
@endpush
@endonce
