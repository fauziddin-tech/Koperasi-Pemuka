@extends('layouts.app')
@section('title', 'Ajukan Pinjaman')
@section('content')
<div class="page-head"><h1>Ajukan Pinjaman</h1></div>
@if ($adaPengajuan)
    <div class="alert warn">Anda masih memiliki pengajuan yang menunggu persetujuan. <a href="{{ route('anggota.pinjaman') }}">Lihat</a></div>
@else
<div class="grid g2">
    <div class="card">
        <form method="post" action="{{ route('anggota.pinjaman.store') }}" class="stack">
            @csrf
            <div class="field"><label>Jumlah pinjaman (Rp)</label><input type="text" id="pokok" name="pokok" value="{{ old('pokok') }}" data-rupiah inputmode="numeric" required><div class="hint">Maksimal {{ rp($maksPinjaman) }}</div></div>
            <div class="field"><label>Lama angsuran (bulan)</label><input type="number" id="tenor" name="tenor" value="{{ old('tenor', 10) }}" min="1" max="{{ $maksTenor }}" required></div>
            <input type="hidden" id="bunga" value="{{ $bunga }}">
            <div class="field"><label>Keperluan</label><input type="text" name="tujuan" value="{{ old('tujuan') }}" maxlength="255" required></div>
            <label class="check"><input type="checkbox" name="setuju" value="1" required> Saya bersedia membayar angsuran tepat waktu sesuai jadwal dan ketentuan koperasi (bunga {{ $bunga }}% flat per bulan, biaya admin {{ $adminPersen }}%).</label>
            <div><button class="btn primary">Kirim Pengajuan</button></div>
        </form>
    </div>
    <div>@include('admin.loans._simulasi')</div>
</div>
@endif
@endsection
