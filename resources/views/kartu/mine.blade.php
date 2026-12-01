@extends('layouts.app')
@section('title', 'Kartu Anggota')
@section('content')
@include('kartu._style')
<style>
    .kartu-wrap { display: flex; justify-content: center; padding: 8px 0 4px; }
    .kartu-zoom { zoom: 1.6; }
    @media (max-width: 860px) { .kartu-zoom { zoom: 1.2; } }
    @media (max-width: 600px) { .kartu-wrap { margin: 0 -10px; } .kartu-zoom { zoom: .9; } }
    @media print { .kartu-zoom { zoom: 1; } .kartu-wrap { justify-content: flex-start; } }
</style>
<div class="page-head">
    <div><h1>Kartu Anggota</h1><small>Tunjukkan kartu ini saat bertransaksi. QR bisa dipindai pengurus untuk memastikan keanggotaan.</small></div>
    <button class="btn primary no-print" data-print><x-icon name="printer" /> Cetak Kartu</button>
</div>
<div class="card no-print">
    <h2>Foto di Kartu</h2>
    @include('partials.foto-upload', ['member' => $card['member']])
</div>
<div class="card">
    <div class="kartu-wrap"><div class="kartu-zoom">@include('kartu._card', ['card' => $card])</div></div>
</div>
@endsection
