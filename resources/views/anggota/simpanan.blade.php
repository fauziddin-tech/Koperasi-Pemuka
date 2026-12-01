@extends('layouts.app')
@section('title', 'Simpanan Saya')
@section('content')
<div class="page-head"><h1>Simpanan Saya</h1></div>
<div class="grid g4" style="margin-bottom:18px">
    <div class="stat brand"><div class="label">Total</div><div class="value">{{ rp($saldo['total']) }}</div></div>
    <div class="stat"><div class="label">Pokok</div><div class="value">{{ rp($saldo['pokok']) }}</div></div>
    <div class="stat"><div class="label">Wajib</div><div class="value">{{ rp($saldo['wajib']) }}</div></div>
    <div class="stat"><div class="label">Sukarela</div><div class="value">{{ rp($saldo['sukarela']) }}</div></div>
</div>
<div class="card">@include('anggota._simpanan_table', ['savings' => $savings]){{ $savings->links() }}</div>
@endsection
