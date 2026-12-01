@extends('layouts.app')
@section('title', 'Cadangan & Cek Sistem')
@section('content')
<div class="page-head">
    <div><h1>Cadangan &amp; Cek Sistem</h1><small>Cadangan database harian dan pemeriksaan kesehatan &amp; keamanan server.</small></div>
    <form method="post" action="{{ route('admin.system.backup') }}">@csrf<button class="btn primary">💾 Buat Cadangan Sekarang</button></form>
</div>

<div class="grid g3" style="margin-bottom:16px">
    <div class="stat"><div class="label">✅ Aman</div><div class="value" style="color:var(--brand)">{{ $ringkas['ok'] }}</div></div>
    <div class="stat"><div class="label">⚠️ Perlu perhatian</div><div class="value" style="color:var(--warn)">{{ $ringkas['warn'] }}</div></div>
    <div class="stat"><div class="label">❌ Masalah</div><div class="value" style="color:var(--danger)">{{ $ringkas['bad'] }}</div></div>
</div>

<div class="grid g2">
    <div>
        @foreach ($cek as $grup => $items)
        <div class="card">
            <h2>{{ $grup }}</h2>
            <div class="table-wrap"><table>
                <tbody>@foreach ($items as $c)
                    <tr>
                        <td style="width:28px">{{ ['ok' => '✅', 'warn' => '⚠️', 'bad' => '❌'][$c['status']] }}</td>
                        <td><strong>{{ $c['nama'] }}</strong><br><small class="muted">{{ $c['detail'] }}</small></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        </div>
        @endforeach
    </div>
    <div>
        <div class="card">
            <h2>File Cadangan di Server</h2>
            <p class="muted" style="margin-top:0">Dibuat otomatis setiap hari pukul 08.00 WIB; {{ \App\Services\BackupService::SIMPAN }} file terakhir disimpan. File berisi data pribadi anggota: simpan di tempat aman dan jangan dibagikan.</p>
            <div class="table-wrap"><table>
                <thead><tr><th>File</th><th class="num">Ukuran</th><th></th></tr></thead>
                <tbody>@forelse ($files as $f)
                    <tr>
                        <td>{{ date('d/m/Y H:i', $f['waktu']) }}<br><small class="muted">{{ $f['nama'] }}</small></td>
                        <td class="num">{{ \App\Services\SystemCheckService::ukuran($f['ukuran']) }}</td>
                        <td><a class="btn sm" href="{{ route('admin.system.download', $f['nama']) }}">Unduh</a></td>
                    </tr>
                @empty<tr><td colspan="3" class="empty">Belum ada cadangan. Klik "Buat Cadangan Sekarang".</td></tr>@endforelse</tbody>
            </table></div>
        </div>
        <div class="card">
            <h2>Salinan di Luar Server</h2>
            <p class="muted" style="margin-top:0">Agar data tetap aman bila hosting bermasalah, GitHub Actions mengunduh cadangan harian, <strong>mengenkripsinya</strong> (AES-256) dengan sandi <code>BACKUP_PASSWORD</code>, lalu menyimpannya 30 hari di tab <em>Actions</em> repositori. Tanpa sandi itu file tidak bisa dibuka.</p>
            <ol style="padding-left:18px;margin:0;font-size:14px">
                <li>GitHub repositori › Settings › Secrets and variables › Actions › <strong>New repository secret</strong>: nama <code>BACKUP_PASSWORD</code>, isi sandi panjang (simpan juga di tempat aman, mis. buku catatan bendahara).</li>
                <li>Mengambil salinan: tab Actions › <em>Tugas Harian</em> › pilih tanggal › Artifacts › unduh.</li>
                <li>Membuka: <code>openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -in backup.sql.gz.enc -out backup.sql.gz</code></li>
            </ol>
            @unless ($adaKunciGithub)<div class="alert warn" style="margin:12px 0 0">DEPLOY_TOKEN belum diisi di .env server, sehingga cadangan harian otomatis belum berjalan.</div>@endunless
        </div>
        <div class="card">
            <h2>Cara Memulihkan</h2>
            <ol style="padding-left:18px;margin:0;font-size:14px">
                <li>Unduh file cadangan (.sql.gz).</li>
                <li>cPanel › phpMyAdmin › pilih database koperasi › tab <strong>Impor</strong> › pilih file › Kirim.</li>
                <li>Semua tabel diganti dengan isi cadangan. Lakukan hanya bila benar-benar perlu, sebaiknya bersama pengembang.</li>
            </ol>
        </div>
    </div>
</div>
@endsection
