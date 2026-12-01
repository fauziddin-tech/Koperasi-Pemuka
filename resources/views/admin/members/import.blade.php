@extends('layouts.app')
@section('title', 'Impor Anggota')
@section('content')
<div class="page-head">
    <div><h1>Impor Anggota dari Excel</h1><small>Tambahkan banyak warga sekaligus, sekaligus saldo awal simpanan bila koperasi sudah berjalan.</small></div>
    <a class="btn" href="{{ route('admin.members.index') }}">Kembali</a>
</div>
<div class="grid g2">
    <div class="card">
        <h2>1. Unduh &amp; isi template</h2>
        <p><a class="btn primary" href="{{ route('admin.members.import.template') }}"><x-icon name="download" /> Unduh Template Excel</a></p>
        <ul class="muted" style="padding-left:18px;margin:0">
            <li>Satu baris = satu anggota. Hapus 2 baris contoh sebelum upload.</li>
            <li>Hanya kolom <strong>Nama</strong> yang wajib. Kolom lain boleh kosong.</li>
            <li><strong>No Anggota</strong> kosong = dibuat otomatis (KP-0001, KP-0002, …).</li>
            <li><strong>Tanggal Masuk</strong> format tgl/bln/tahun, mis. <code>15/03/2026</code>. Kosong = hari ini.</li>
            <li>Kolom simpanan diisi <strong>saldo yang sudah ada</strong> (angka saja, tanpa titik/Rp). Kosongkan bila belum ada.</li>
            <li>File Excel sendiri juga boleh, asalkan baris pertama berisi judul kolom seperti template.</li>
        </ul>
    </div>
    <div class="card">
        <h2>2. Upload file</h2>
        <form method="post" action="{{ route('admin.members.import.upload') }}" enctype="multipart/form-data" class="stack">
            @csrf
            <div class="field"><label>File (.xlsx atau .csv, maks. 5 MB)</label>
                <input type="file" name="file" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required></div>
            <label class="check"><input type="checkbox" name="buat_akun" value="1" checked> Buatkan akun login portal untuk setiap anggota (login dengan No. HP + PIN 6 angka)</label>
            <label class="check"><input type="checkbox" name="pokok_default" value="1"> Jika kolom Simpanan Pokok kosong, catat simpanan pokok {{ rp($pokok) }} (sesuai pengaturan)</label>
            <div><button class="btn primary">Periksa Data</button></div>
            <small class="muted">Data belum disimpan. Anda akan melihat pratinjau dan pemeriksaan kesalahan terlebih dahulu.</small>
        </form>
    </div>
</div>
<div class="card">
    <h2>Kolom yang dikenali</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Judul kolom</th><th>Contoh</th><th>Judul lain yang juga diterima</th></tr></thead>
        <tbody>@foreach ($columns as $key => [$label, $contoh, $alias])
            <tr><td><strong>{{ $label }}</strong>@if ($key === 'nama') <span class="badge warn">wajib</span>@endif</td><td>{{ $contoh }}</td><td><small>{{ implode(', ', $alias) }}</small></td></tr>
        @endforeach</tbody>
    </table></div>
</div>
@endsection
