@extends('layouts.app')
@section('title', 'Tagihan & Pengingat')
@section('content')
<div class="page-head">
    <div><h1>Tagihan &amp; Pengingat</h1><small>Angsuran belum dibayar dengan jatuh tempo s.d. {{ tgl($sampai) }}. Klik tombol WA untuk mengirim pengingat.</small></div>
    <form class="filters" method="get" style="margin:0">
        <div class="field"><label>Sampai tanggal</label><input type="date" name="sampai" value="{{ $sampai }}"></div>
        <button class="btn">Tampilkan</button>
    </form>
</div>
<div class="card">
    @include('admin.loans._tagihan_table', ['items' => $items, 'kosong' => 'Tidak ada tagihan.'])
    @if ($items->isNotEmpty())<p><strong>Total tagihan: {{ rp($items->sum(fn ($i) => $i->jumlah())) }}</strong></p>@endif
</div>
@endsection
