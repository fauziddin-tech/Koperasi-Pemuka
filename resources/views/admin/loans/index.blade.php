@extends('layouts.app')
@section('title', 'Pinjaman')
@section('content')
<div class="page-head">
    <h1>Pinjaman</h1>
    <a class="btn primary" href="{{ route('admin.loans.create') }}">+ Pinjaman Baru</a>
</div>
<div class="tabs">
    @foreach (['aktif' => 'Berjalan', 'pengajuan' => 'Pengajuan', 'lunas' => 'Lunas', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $k => $v)
        <a href="{{ route('admin.loans.index', ['status' => $k]) }}" @class(['on' => $status === $k])>{{ $v }}</a>
    @endforeach
</div>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>No.</th><th>Anggota</th><th>Tanggal</th><th class="num">Pokok</th><th>Bunga/Tenor</th><th class="num">Angsuran/bln</th><th>Progres</th><th class="num">Sisa</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($loans as $l)
            @php($lunas = $l->installments->whereNotNull('tanggal_bayar')->count())
            <tr>
                <td><a href="{{ route('admin.loans.show', $l) }}">{{ $l->no_pinjaman ?? 'Pengajuan #'.$l->id }}</a></td>
                <td>{{ $l->member->nama }}<br><small>{{ $l->member->rumah() }}</small></td>
                <td>{{ tgl($l->tanggal_cair ?? $l->tanggal_pengajuan) }}</td>
                <td class="num">{{ rp($l->pokok) }}</td>
                <td>{{ rtrim(rtrim(number_format($l->bunga_persen, 2, ',', '.'), '0'), ',') }}% · {{ $l->tenor }} bln</td>
                <td class="num">{{ rp(intdiv($l->pokok, max(1, $l->tenor)) + $l->bungaPerBulan()) }}</td>
                <td>{{ $l->installments->isEmpty() ? '-' : $lunas.'/'.$l->tenor }}</td>
                <td class="num">{{ $l->status === 'aktif' ? rp($l->sisaTagihan()) : '-' }}</td>
                <td><span class="badge {{ $l->status }}">{{ $l->statusLabel() }}</span></td>
            </tr>
        @empty
            <tr><td colspan="9" class="empty">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $loans->links() }}
</div>
@endsection
