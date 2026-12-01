<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Cetak Kartu Anggota · {{ setting('nama_koperasi') }}</title>
    @include('kartu._style')
    <style>
        @page { size: A4 portrait; margin: 8mm 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9eeeb; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .bar { position: sticky; top: 0; z-index: 2; background: #12382a; color: #fff; padding: 10px 16px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .bar .grow { flex: 1; font-size: 14px; }
        .bar a, .bar button { font: inherit; font-size: 14px; padding: 7px 14px; border-radius: 8px; border: 1px solid rgba(255,255,255,.35); background: transparent; color: #fff; cursor: pointer; text-decoration: none; }
        .bar button { background: #3fae80; border-color: #3fae80; }
        .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; background: #fff; padding: 8mm 10mm; box-shadow: 0 2px 12px rgba(0,0,0,.12);
            display: grid; grid-template-columns: repeat(2, 85.6mm); grid-auto-rows: 54mm; gap: 2.5mm 4mm; justify-content: center; align-content: start; }
        .tips { max-width: 210mm; margin: 0 auto; font-size: 13px; color: #4a5751; padding: 0 4px; }
        @media screen and (max-width: 860px) { .sheet { transform-origin: top left; zoom: .5; } }
        @media print {
            body { background: #fff; }
            .bar, .tips { display: none !important; }
            .sheet { margin: 0; padding: 0; box-shadow: none; width: auto; min-height: 0; break-after: page; }
            .sheet:last-of-type { break-after: auto; }
        }
    </style>
</head>
<body>
<div class="bar">
    <span class="grow">{{ count($cards) }} kartu · {{ (int) ceil(count($cards) / 10) }} lembar A4</span>
    <a href="{{ $back }}">Kembali</a>
    <button type="button" data-print>🖨 Cetak</button>
</div>
<p class="tips">Saat mencetak: pilih kertas <b>A4</b>, skala <b>100% / Actual size</b> (jangan "Fit to page"), dan aktifkan <b>Background graphics</b>. Gunting mengikuti garis tepi kartu, lalu laminasi bila perlu.</p>
@foreach (array_chunk($cards, 10) as $page)
    <div class="sheet">
        @foreach ($page as $card)
            @include('kartu._card', ['card' => $card])
        @endforeach
    </div>
@endforeach
<script src="{{ asset('js/ui.js') }}?v=1"></script>
</body>
</html>
