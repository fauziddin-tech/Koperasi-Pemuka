@extends('layouts.app')
@section('title', 'Anggota')
@section('content')
<div class="page-head">
    <h1>Anggota</h1>
    <div class="actions">
        <a class="btn" href="{{ route('admin.members.import') }}"><x-icon name="upload" /> Impor dari Excel</a>
        <button class="btn" type="submit" form="cards-form" id="cards-btn"><x-icon name="id-card" /> <span id="cards-label">Cetak Kartu</span></button>
        <a class="btn primary" href="{{ route('admin.members.create') }}">+ Tambah Anggota</a>
    </div>
</div>
<form id="cards-form" method="get" action="{{ route('admin.cards.print') }}" target="_blank">
    <input type="hidden" name="q" value="{{ $q }}"><input type="hidden" name="status" value="{{ $status }}">
</form>
<div class="card">
    <form class="filters" method="get">
        <div class="field" style="flex:1"><label>Cari</label><input type="search" name="q" value="{{ $q }}" placeholder="Nama, no. anggota, blok, no. HP"></div>
        <div class="field"><label>Status</label>
            <select name="status">@foreach (['aktif' => 'Aktif', 'keluar' => 'Keluar', 'semua' => 'Semua'] as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach</select></div>
        <button class="btn">Cari</button>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th style="width:36px"><input type="checkbox" id="pick-all" aria-label="Pilih semua"></th><th>No.</th><th>Nama</th><th>Rumah</th><th>No. HP</th><th>Masuk</th><th>Status</th><th>Portal</th></tr></thead>
        <tbody>
        @forelse ($members as $m)
            <tr>
                <td><input type="checkbox" name="ids[]" value="{{ $m->id }}" form="cards-form" class="pick"></td>
                <td>{{ $m->no_anggota }}</td>
                <td><a href="{{ route('admin.members.show', $m) }}"><strong>{{ $m->nama }}</strong></a></td>
                <td>{{ $m->rumah() }}</td>
                <td>{{ $m->no_hp ?: '-' }}</td>
                <td>{{ tgl($m->tanggal_masuk) }}</td>
                <td><span class="badge {{ $m->status }}">{{ ucfirst($m->status) }}</span></td>
                <td>{!! $m->user_id ? '<span class="badge ok">Ada</span>' : '<span class="badge">Belum</span>' !!}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">Belum ada anggota.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $members->links() }}
    <small class="muted">Centang anggota lalu klik <strong>Cetak Kartu</strong>. Tanpa centang, kartu dicetak untuk semua anggota sesuai filter.</small>
</div>
@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function () {
    var all = document.getElementById('pick-all'), btn = document.getElementById('cards-label');
    var picks = function () { return document.querySelectorAll('.pick'); };
    var upd = function () { var n = document.querySelectorAll('.pick:checked').length; btn.textContent = n ? 'Cetak Kartu (' + n + ')' : 'Cetak Kartu'; };
    all && all.addEventListener('change', function () { picks().forEach(function (c) { c.checked = all.checked; }); upd(); });
    picks().forEach(function (c) { c.addEventListener('change', upd); });
})();
</script>
@endpush
@endsection
