<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $nomor }} · {{ setting('nama_koperasi') }}</title>
    @include('partials.favicon')
    <style>
        @if ($ukuran === 'a5') @page { size: A5 portrait; margin: 9mm; }
        @else @page { size: {{ $ukuran }}mm auto; margin: 2mm 0; }
        @endif
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9eeeb; color: #111; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bar { position: sticky; top: 0; background: #12382a; color: #fff; padding: 10px 14px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; z-index: 2; }
        .bar .grow { flex: 1; font-size: 14px; }
        .bar a, .bar button { font: inherit; font-size: 13px; padding: 6px 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,.35); background: transparent; color: #fff; cursor: pointer; text-decoration: none; }
        .bar a.on { background: rgba(255,255,255,.2); }
        .bar button.primary { background: #3fae80; border-color: #3fae80; }
        .slip { background: #fff; margin: 16px auto; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        table { width: 100%; border-collapse: collapse; }
        /* ===== A5 ===== */
        .a5 { width: 148mm; min-height: 150mm; padding: 9mm; font-size: 10pt; }
        .a5 .head { display: flex; gap: 4mm; align-items: center; border-bottom: .5mm solid #1f7a55; padding-bottom: 3mm; }
        .a5 .head img { width: 14mm; height: 14mm; object-fit: contain; }
        .a5 .org { font-weight: 800; font-size: 12pt; } .a5 .addr { font-size: 8pt; color: #555; }
        .a5 h1 { font-size: 12pt; letter-spacing: .06em; text-align: center; margin: 4mm 0 1mm; }
        .a5 .no { text-align: center; font-size: 9pt; color: #444; margin-bottom: 3mm; }
        .a5 .meta td { padding: .8mm 0; vertical-align: top; } .a5 .meta td:first-child { width: 32mm; color: #555; }
        .a5 .rinci { margin-top: 3mm; border-top: .3mm solid #999; border-bottom: .3mm solid #999; }
        .a5 .rinci td { padding: 1.2mm 0; border-bottom: .2mm dotted #ccc; }
        .a5 .rinci tr.total td { font-weight: 800; font-size: 11pt; border-bottom: 0; border-top: .3mm solid #999; }
        .a5 .terbilang { font-style: italic; font-size: 9pt; margin: 2mm 0; padding: 2mm 3mm; background: #f1f6f3; border-radius: 1.5mm; }
        .a5 .saldo td { padding: .6mm 0; font-size: 9pt; }
        .a5 .foot { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 5mm; gap: 4mm; }
        .a5 .ttd { text-align: center; font-size: 9pt; width: 38mm; } .a5 .ttd .sp { height: 15mm; } .a5 .ttd .nm { border-top: .2mm solid #333; padding-top: 1mm; }
        .a5 .qr { text-align: center; font-size: 6.5pt; color: #555; } .a5 .qr svg { width: 22mm; height: 22mm; display: block; margin: 0 auto; }
        /* ===== Thermal 58/80 mm ===== */
        .th { padding: 2mm 3mm; font-family: "Courier New", ui-monospace, monospace; line-height: 1.3; }
        .th.w58 { width: 58mm; font-size: 8.4pt; } .th.w80 { width: 80mm; font-size: 9.6pt; }
        .th .c { text-align: center; } .th .b { font-weight: 700; }
        .th .hr { border-top: 1px dashed #000; margin: 1.5mm 0; }
        .th img.logo { width: 12mm; height: 12mm; object-fit: contain; filter: grayscale(1); }
        .th td { padding: .2mm 0; vertical-align: top; }
        .th .qr svg { width: 26mm; height: 26mm; display: block; margin: 1mm auto 0; }
        .th .small { font-size: .85em; }
        @media print {
            body { background: #fff; } .bar { display: none !important; }
            .slip { margin: 0; box-shadow: none; } .a5 { width: auto; min-height: 0; padding: 0; }
        }
    </style>
</head>
<body>
<div class="bar">
    <span class="grow">{{ $judul }} · {{ $nomor }}</span>
    @foreach (['a5' => 'A5', '58' => 'Thermal 58mm', '80' => 'Thermal 80mm'] as $k => $v)
        <a href="{{ request()->fullUrlWithQuery(['ukuran' => $k, 'print' => null]) }}" @class(['on' => $ukuran === $k])>{{ $v }}</a>
    @endforeach
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}">Kembali</a>
    <button class="primary" data-print>🖨 Cetak</button>
</div>

@if ($ukuran === 'a5')
<div class="slip a5">
    <div class="head">
        @if ($logo = logo_url())<img src="{{ $logo }}" alt="">@endif
        <div><div class="org">{{ setting('nama_koperasi') }}</div><div class="addr">{{ setting('alamat_koperasi') }}</div></div>
    </div>
    <h1>{{ $judul }}</h1>
    <div class="no">No. {{ $nomor }}</div>
    <table class="meta">
        <tr><td>Tanggal</td><td>: {{ tgl($tanggal, 'd F Y') }}</td></tr>
        <tr><td>Nama anggota</td><td>: <strong>{{ $member->nama }}</strong> ({{ $member->no_anggota }})</td></tr>
        <tr><td>Alamat</td><td>: {{ $member->rumah() }}</td></tr>
        @isset($pinjaman)<tr><td>No. pinjaman</td><td>: {{ $pinjaman->no_pinjaman }} ({{ rp($pinjaman->pokok) }}, {{ $pinjaman->tenor }} bln)</td></tr>@endisset
        <tr><td>Diterima di</td><td>: {{ $akun }}</td></tr>
    </table>
    <table class="rinci">
        @foreach ($rincian as [$lbl, $jml])<tr><td>{{ $lbl }}</td><td class="num">{{ rp($jml) }}</td></tr>@endforeach
        <tr class="total"><td>JUMLAH</td><td class="num">{{ rp($total) }}</td></tr>
    </table>
    <div class="terbilang">Terbilang: <strong>{{ ucfirst($terbilang) }}</strong></div>
    <table class="saldo">@foreach ($saldo as [$lbl, $v])<tr><td>{{ $lbl }}</td><td class="num"><strong>{{ is_int($v) ? rp($v) : $v }}</strong></td></tr>@endforeach</table>
    @if ($keterangan)<p style="font-size:9pt;margin:2mm 0 0">Keterangan: {{ $keterangan }}</p>@endif
    <div class="foot">
        <div class="ttd">{{ $ttd_kiri }}<div class="sp"></div><div class="nm">{{ $ttd_kiri === 'Penerima' ? $member->nama : '( '.str_repeat('.', 22).' )' }}</div></div>
        <div class="qr">{!! $qr !!}Pindai untuk cek keaslian</div>
        <div class="ttd">Petugas<div class="sp"></div><div class="nm">{{ $petugas ?: '( '.str_repeat('.', 22).' )' }}</div></div>
    </div>
    <p style="font-size:7.5pt;color:#666;margin:4mm 0 0;text-align:center">Dicetak {{ now()->format('d/m/Y H:i') }} · Simpan slip ini sebagai bukti transaksi yang sah.</p>
</div>
@else
<div class="slip th w{{ $ukuran }}">
    <div class="c">
        @if ($logo = logo_url())<img class="logo" src="{{ $logo }}" alt=""><br>@endif
        <span class="b">{{ setting('nama_koperasi') }}</span><br>
        <span class="small">{{ setting('alamat_koperasi') }}</span>
    </div>
    <div class="hr"></div>
    <div class="c b">{{ $judul }}</div>
    <div class="c small">{{ $nomor }}</div>
    <div class="hr"></div>
    <table>
        <tr><td>Tgl</td><td class="num">{{ $tanggal->format('d/m/Y') }}</td></tr>
        <tr><td>Anggota</td><td class="num">{{ $member->no_anggota }}</td></tr>
        <tr><td colspan="2" class="b">{{ $member->nama }}</td></tr>
        @isset($pinjaman)<tr><td>Pinjaman</td><td class="num">{{ $pinjaman->no_pinjaman }}</td></tr>@endisset
        <tr><td>Via</td><td class="num">{{ $akun }}</td></tr>
    </table>
    <div class="hr"></div>
    <table>@foreach ($rincian as [$lbl, $jml])<tr><td colspan="2">{{ $lbl }}</td></tr><tr><td></td><td class="num">{{ rp($jml) }}</td></tr>@endforeach</table>
    <div class="hr"></div>
    <table><tr class="b"><td>TOTAL</td><td class="num">{{ rp($total) }}</td></tr></table>
    <div class="small">({{ ucfirst($terbilang) }})</div>
    <div class="hr"></div>
    <table class="small">@foreach ($saldo as [$lbl, $v])<tr><td>{{ $lbl }}</td><td class="num">{{ is_int($v) ? rp($v) : $v }}</td></tr>@endforeach</table>
    @if ($keterangan)<div class="small">{{ $keterangan }}</div>@endif
    <div class="hr"></div>
    <div class="small">Petugas: {{ $petugas ?: '-' }}</div>
    <div class="qr c small">{!! $qr !!}Pindai untuk cek keaslian</div>
    <div class="c small" style="margin-top:1mm">Terima kasih</div>
    <div class="c small">{{ now()->format('d/m/Y H:i') }}</div>
</div>
@endif
@if (request()->boolean('print'))<script nonce="{{ csp_nonce() }}">window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>@endif
<script src="{{ asset('js/ui.js') }}?v=1"></script>
</body>
</html>
