@extends('layouts.app')
@section('title', 'Cadangan & Cek Sistem')
@section('content')
<div class="page-head">
    <div><h1>Cadangan &amp; Cek Sistem</h1><small>Cadangan database harian dan pemeriksaan kesehatan &amp; keamanan server.</small></div>
    <form method="post" action="{{ route('admin.system.backup') }}">@csrf<button class="btn primary"><x-icon name="database" /> Buat Cadangan Sekarang</button></form>
</div>

@php($total = max(1, $ringkas['ok'] + $ringkas['warn'] + $ringkas['bad']))
@php($skor = (int) round(($ringkas['ok'] + $ringkas['warn'] * 0.5) / $total * 100))
<div class="card health">
    <div class="health-head">
        <div>
            <div class="health-label">Skor kesehatan sistem</div>
            <div class="health-score {{ $ringkas['bad'] ? 'bad' : ($ringkas['warn'] ? 'warn' : 'ok') }}">{{ $skor }}<span>/100</span></div>
        </div>
        <div class="health-legend">
            <span><i class="lg ok"></i>{{ $ringkas['ok'] }} aman</span>
            <span><i class="lg warn"></i>{{ $ringkas['warn'] }} perlu perhatian</span>
            <span><i class="lg bad"></i>{{ $ringkas['bad'] }} masalah</span>
        </div>
    </div>
    <div class="hbar" role="img" aria-label="{{ $ringkas['ok'] }} aman, {{ $ringkas['warn'] }} perlu perhatian, {{ $ringkas['bad'] }} masalah dari {{ $total }} pemeriksaan">
        @foreach (['ok', 'warn', 'bad'] as $st)@if ($ringkas[$st])<i class="{{ $st }}" style="width:{{ round($ringkas[$st] / $total * 100, 2) }}%"></i>@endif @endforeach
    </div>
    <div class="health-foot muted">{{ $total }} pemeriksaan · diperiksa {{ now()->format('d/m/Y H:i') }} · <a href="{{ route('admin.system.index') }}"><x-icon name="refresh" /> Periksa ulang</a></div>
</div>

<div class="grid g2">
    <div>
        @foreach ($cek as $grup => $items)
        @php($g = \App\Services\SystemCheckService::ringkas($items->all()))
        <div class="card">
            <div class="grp-head"><h2>{{ $grup }}</h2><span class="muted">{{ $g['ok'] }}/{{ $items->count() }} aman</span></div>
            <div class="hbar sm">@foreach (['ok', 'warn', 'bad'] as $st)@if ($g[$st])<i class="{{ $st }}" style="width:{{ round($g[$st] / $items->count() * 100, 2) }}%"></i>@endif @endforeach</div>
            <div class="table-wrap"><table>
                <tbody>@foreach ($items as $c)
                    <tr>
                        <td style="width:28px" class="st-{{ $c['status'] }}"><x-icon :name="['ok' => 'check-circle', 'warn' => 'alert', 'bad' => 'x-circle'][$c['status']]" size="18" /><span class="sr-only">{{ ['ok' => 'Aman', 'warn' => 'Perhatian', 'bad' => 'Masalah'][$c['status']] }}</span></td>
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
