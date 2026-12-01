@extends('layouts.app')
@section('title', 'Pratinjau Impor')
@section('content')
<div class="page-head">
    <div><h1>Pratinjau Impor</h1><small>File: {{ $data['file'] }} · {{ $items->count() }} baris</small></div>
    <a class="btn" href="{{ route('admin.members.import') }}">Upload Ulang</a>
</div>
<div class="grid g3" style="margin-bottom:18px">
    <div class="stat brand"><div class="label">Siap diimpor</div><div class="value">{{ $valid }}</div></div>
    <div class="stat"><div class="label">Bermasalah (dilewati)</div><div class="value" style="color:{{ $invalid ? 'var(--danger)' : 'inherit' }}">{{ $invalid }}</div></div>
    <div class="stat"><div class="label">Opsi</div><div class="sub" style="font-size:13px;margin-top:6px">
        {{ $data['buat_akun'] ? 'Akun portal: dibuat' : 'Akun portal: tidak dibuat' }}<br>
        {{ $data['pokok_default'] ? 'Pokok kosong diisi '.rp($pokok) : 'Pokok kosong tidak dicatat' }}</div></div>
</div>
@if ($invalid)
    <div class="alert warn">Baris bermasalah <strong>tidak akan diimpor</strong>. Perbaiki di Excel lalu upload ulang, atau lanjutkan untuk mengimpor baris yang valid saja.</div>
@endif
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Baris</th><th>No.</th><th>Nama</th><th>Rumah</th><th>No HP</th><th>Masuk</th><th class="num">Pokok</th><th class="num">Wajib</th><th class="num">Sukarela</th><th>Status</th></tr></thead>
        <tbody>
        @foreach ($items as $it)
            @php($d = $it['data'])
            <tr @if ($it['errors']) style="background:var(--danger-soft)" @endif>
                <td>{{ $it['line'] }}</td>
                <td>{{ $d['no_anggota'] ?: 'otomatis' }}</td>
                <td>{{ $d['nama'] ?: '—' }}@if ($d['nik'])<br><small>NIK {{ $d['nik'] }}</small>@endif</td>
                <td>{{ trim(($d['blok'] ? 'Blok '.$d['blok'] : '').' '.($d['no_rumah'] ? 'No. '.$d['no_rumah'] : '')) ?: '-' }}</td>
                <td>{{ $d['no_hp'] ?: '-' }}</td>
                <td>{{ tgl($d['tanggal_masuk']) }}</td>
                <td class="num">{{ $d['simpanan_pokok'] !== null ? rp($d['simpanan_pokok'], false) : ($data['pokok_default'] ? rp($pokok, false) : '-') }}</td>
                <td class="num">{{ $d['simpanan_wajib'] !== null ? rp($d['simpanan_wajib'], false) : '-' }}</td>
                <td class="num">{{ $d['simpanan_sukarela'] !== null ? rp($d['simpanan_sukarela'], false) : '-' }}</td>
                <td>
                    @foreach ($it['errors'] as $e)<div class="badge bad" style="white-space:normal;margin:1px 0">{{ $e }}</div>@endforeach
                    @foreach ($it['warnings'] as $w)<div class="badge warn" style="white-space:normal;margin:1px 0">{{ $w }}</div>@endforeach
                    @if (! $it['errors'] && ! $it['warnings'])<span class="badge ok">OK</span>@endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@if ($valid)
<form method="post" action="{{ route('admin.members.import.store') }}" class="actions" data-confirm="Impor {{ $valid }} anggota sekarang?">
    @csrf <input type="hidden" name="token" value="{{ $data['token'] }}">
    <button class="btn primary">Impor {{ $valid }} Anggota</button>
    <a class="btn" href="{{ route('admin.members.import') }}">Batal</a>
</form>
@endif
@endsection
