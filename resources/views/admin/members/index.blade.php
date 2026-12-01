@extends('layouts.app')
@section('title', 'Anggota')
@section('content')
<div class="page-head">
    <h1>Anggota</h1>
    <div class="actions">
        <a class="btn" href="{{ route('admin.members.import') }}">⬆ Impor dari Excel</a>
        <a class="btn primary" href="{{ route('admin.members.create') }}">+ Tambah Anggota</a>
    </div>
</div>
<div class="card">
    <form class="filters" method="get">
        <div class="field" style="flex:1"><label>Cari</label><input type="search" name="q" value="{{ $q }}" placeholder="Nama, no. anggota, blok, no. HP"></div>
        <div class="field"><label>Status</label>
            <select name="status">@foreach (['aktif' => 'Aktif', 'keluar' => 'Keluar', 'semua' => 'Semua'] as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach</select></div>
        <button class="btn">Cari</button>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>No.</th><th>Nama</th><th>Rumah</th><th>No. HP</th><th>Masuk</th><th>Status</th><th>Portal</th></tr></thead>
        <tbody>
        @forelse ($members as $m)
            <tr>
                <td>{{ $m->no_anggota }}</td>
                <td><a href="{{ route('admin.members.show', $m) }}"><strong>{{ $m->nama }}</strong></a></td>
                <td>{{ $m->rumah() }}</td>
                <td>{{ $m->no_hp ?: '-' }}</td>
                <td>{{ tgl($m->tanggal_masuk) }}</td>
                <td><span class="badge {{ $m->status }}">{{ ucfirst($m->status) }}</span></td>
                <td>{!! $m->user_id ? '<span class="badge ok">Ada</span>' : '<span class="badge">Belum</span>' !!}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Belum ada anggota.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $members->links() }}
</div>
@endsection
