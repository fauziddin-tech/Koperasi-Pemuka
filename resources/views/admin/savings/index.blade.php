@extends('layouts.app')
@section('title', 'Simpanan')
@section('content')
<div class="page-head">
    <h1>Transaksi Simpanan</h1>
    <div class="actions">
        <a class="btn primary" href="{{ route('admin.savings.create') }}">+ Setoran</a>
        <a class="btn" href="{{ route('admin.savings.create', ['tipe' => 'tarik']) }}">Penarikan</a>
        <a class="btn" href="{{ route('admin.savings.massal') }}">Setor Wajib Massal</a>
    </div>
</div>
<div class="card">
    <form class="filters" method="get">
        <div class="field"><label>Anggota</label><select name="member_id"><option value="">Semua</option>
            @foreach ($members as $m)<option value="{{ $m->id }}" @selected(($f['member_id'] ?? '') == $m->id)>{{ $m->nama }} ({{ $m->no_anggota }})</option>@endforeach</select></div>
        <div class="field"><label>Jenis</label><select name="jenis"><option value="">Semua</option>
            @foreach (\App\Models\Saving::JENIS as $k => $v)<option value="{{ $k }}" @selected(($f['jenis'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="field"><label>Tipe</label><select name="tipe"><option value="">Semua</option><option value="setor" @selected(($f['tipe'] ?? '') === 'setor')>Setor</option><option value="tarik" @selected(($f['tipe'] ?? '') === 'tarik')>Tarik</option></select></div>
        <div class="field"><label>Dari</label><input type="date" name="dari" value="{{ $f['dari'] ?? '' }}"></div>
        <div class="field"><label>Sampai</label><input type="date" name="sampai" value="{{ $f['sampai'] ?? '' }}"></div>
        <button class="btn">Filter</button>
    </form>
    @include('admin.savings._table', ['savings' => $savings])
    {{ $savings->links() }}
</div>
@endsection
