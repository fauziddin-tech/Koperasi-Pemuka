@extends('layouts.app')
@section('title', 'Pendaftaran Online')
@section('content')
<div class="page-head">
    <div><h1>Pendaftaran Online</h1><small>Pengajuan calon anggota dari halaman <a href="{{ route('daftar.create') }}" target="_blank" rel="noopener">{{ route('daftar.create') }}</a>.
        @if (! setting('pendaftaran_online'))<span class="badge bad">Formulir sedang ditutup</span>@endif</small></div>
</div>
<div class="tabs">@foreach (['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $k => $v)<a href="{{ route('admin.registrations.index', ['status' => $k]) }}" @class(['on' => $status === $k])>{{ $v }}</a>@endforeach</div>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Masuk</th><th>Kode</th><th>Nama</th><th>Rumah</th><th>No. HP</th><th>Status</th><th></th></tr></thead>
        <tbody>@forelse ($items as $r)
            <tr>
                <td>{{ $r->created_at->format('d/m/Y H:i') }}</td>
                <td><code>{{ $r->kode }}</code></td>
                <td>{{ $r->nama }}@if ($r->member)<br><small>{{ $r->member->no_anggota }}</small>@endif</td>
                <td>{{ $r->rumah() }}</td>
                <td>{{ $r->no_hp }}</td>
                <td><span class="badge {{ $r->status === 'diterima' ? 'ok' : ($r->status === 'ditolak' ? 'bad' : 'warn') }}">{{ $r->statusLabel() }}</span></td>
                <td><a class="btn sm {{ $r->status === 'menunggu' ? 'primary' : '' }}" href="{{ route('admin.registrations.show', $r) }}">{{ $r->status === 'menunggu' ? 'Periksa' : 'Lihat' }}</a></td>
            </tr>
        @empty<tr><td colspan="7" class="empty">Tidak ada pendaftaran.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $items->links() }}
</div>
@endsection
