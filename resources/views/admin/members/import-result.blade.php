@extends('layouts.app')
@section('title', 'Hasil Impor')
@section('content')
<div class="page-head">
    <div><h1>Hasil Impor Anggota</h1><small>{{ count($hasil) }} anggota ditambahkan.</small></div>
    <div class="actions no-print"><button class="btn" onclick="window.print()">Cetak</button><a class="btn primary" href="{{ route('admin.members.index') }}">Ke Daftar Anggota</a></div>
</div>
@if (collect($hasil)->whereNotNull('password')->isNotEmpty())
    <div class="alert warn no-print"><strong>Penting:</strong> PIN akun portal hanya ditampilkan <strong>sekali</strong> di halaman ini. Cetak / kirim ke masing-masing warga sekarang (tombol WA), atau reset nanti dari halaman anggota.</div>
@endif
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>No. Anggota</th><th>Nama</th><th>Login (No. HP)</th><th>PIN</th><th class="no-print"></th></tr></thead>
        <tbody>@foreach ($hasil as $h)
            <tr>
                <td>{{ $h['no_anggota'] }}</td>
                <td><a href="{{ route('admin.members.show', $h['member_id']) }}">{{ $h['nama'] }}</a></td>
                <td>@if ($h['username'])<span class="secret">{{ $h['username'] }}</span>@else - @endif</td>
                <td>@if ($h['password'])<span class="secret">{{ $h['password'] }}</span>@else - @endif</td>
                <td class="no-print">
                    @if ($h['password'] && ($link = wa_link($h['no_hp'], "Assalamualaikum/Salam sejahtera Bapak/Ibu {$h['nama']},\n\nAnda terdaftar sebagai anggota ".setting('nama_koperasi')." dengan No. Anggota {$h['no_anggota']}.\n\nCek saldo simpanan & pinjaman di:\n".url('/')."\nLogin: {$h['username']}\nPIN: {$h['password']}\n\nSilakan ganti PIN setelah login dan jangan beritahukan PIN kepada siapa pun. Terima kasih.")))
                        <a class="btn sm wa" href="{{ $link }}" target="_blank" rel="noopener">Kirim WA</a>
                    @endif
                </td>
            </tr>
        @endforeach</tbody>
    </table></div>
</div>
@endsection
