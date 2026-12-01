@extends('layouts.app')
@section('title', 'Pinjaman Baru')
@section('content')
<div class="page-head"><h1>Pinjaman Baru</h1></div>
<div class="grid g2">
<div class="card">
    <form method="post" action="{{ route('admin.loans.store') }}" class="stack">
        @csrf
        <div class="field"><label>Anggota</label>
            <select name="member_id" required><option value="">— pilih anggota —</option>
                @foreach ($members as $m)<option value="{{ $m->id }}" @selected(old('member_id', $selected) == $m->id)>{{ $m->nama }} · {{ $m->no_anggota }} · {{ $m->rumah() }}</option>@endforeach
            </select></div>
        <div class="grid g2">
            <div class="field"><label>Jumlah Pinjaman (Rp)</label><input type="text" id="pokok" name="pokok" value="{{ old('pokok') }}" data-rupiah inputmode="numeric" required><div class="hint">Maksimal {{ rp($maksPinjaman) }}</div></div>
            <div class="field"><label>Tenor (bulan)</label><input type="number" id="tenor" name="tenor" value="{{ old('tenor', 10) }}" min="1" max="{{ $maksTenor }}" required></div>
        </div>
        <div class="grid g2">
            <div class="field"><label>Bunga flat (% per bulan)</label><input type="number" id="bunga" name="bunga_persen" value="{{ old('bunga_persen', $bunga) }}" step="0.01" min="0" max="10" required></div>
            <div class="field"><label>Biaya Admin (Rp)</label><input type="text" id="admin" name="biaya_admin" value="{{ old('biaya_admin') }}" data-rupiah inputmode="numeric" placeholder="otomatis {{ $adminPersen }}%"><div class="hint">Dipotong saat pencairan. Kosongkan untuk {{ $adminPersen }}% otomatis.</div></div>
        </div>
        <div class="field"><label>Tujuan / Keperluan</label><input type="text" name="tujuan" value="{{ old('tujuan') }}" maxlength="255"></div>
        <div class="field"><label>Tanggal Pengajuan</label><input type="date" name="tanggal_pengajuan" value="{{ old('tanggal_pengajuan', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
        <label class="check"><input type="checkbox" name="langsung_cair" value="1" id="cair" @checked(old('langsung_cair'))> Langsung setujui &amp; cairkan</label>
        <div id="cair-wrap" class="grid g2">
            <div class="field"><label>Tanggal Pencairan</label><input type="date" name="tanggal_cair" value="{{ old('tanggal_cair', today()->toDateString()) }}" max="{{ today()->toDateString() }}"></div>
            @include('partials.kas-select', ['name' => 'kas_account_id', 'label' => 'Dicairkan dari'])
        </div>
        <div class="actions"><button class="btn primary">Simpan</button><a class="btn" href="{{ route('admin.loans.index') }}">Batal</a></div>
    </form>
</div>
<div>@include('admin.loans._simulasi')</div>
</div>
@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function () { var c = document.getElementById('cair'), w = document.getElementById('cair-wrap');
  var f = function () { w.style.display = c.checked ? '' : 'none'; }; c.addEventListener('change', f); f(); })();
</script>
@endpush
@endsection
