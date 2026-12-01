@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('content')
<div class="page-head"><div><h1>Log Aktivitas</h1><small>Jejak semua tindakan pengurus &amp; anggota untuk transparansi.</small></div></div>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
        <tbody>@forelse ($logs as $log)
            <tr><td>{{ $log->created_at?->format('d/m/Y H:i') }}</td><td>{{ $log->user?->name ?? '-' }}</td><td><span class="badge info">{{ $log->aksi }}</span></td><td>{{ $log->keterangan }}</td><td><small>{{ $log->ip }}</small></td></tr>
        @empty<tr><td colspan="5" class="empty">Belum ada aktivitas.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $logs->links() }}
</div>
@endsection
