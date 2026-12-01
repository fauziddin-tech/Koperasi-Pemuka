@extends('daftar.layout')
@section('title', 'Pendaftaran Terkirim')
@section('meta')<meta name="robots" content="noindex">@endsection
@section('eyebrow', 'Pendaftaran terkirim')
@section('heading', 'Terima kasih, '.$r->namaDepan().'!')
@section('lead', 'Pengajuan Anda sudah kami terima dan menunggu pemeriksaan pengurus.')

@section('content')
<div class="pub-grid">
    <div class="panel">
        <h2>Kode pendaftaran Anda</h2>
        <div class="kode">{{ $r->kode }}</div>
        <p class="muted" style="font-size:14.5px">Simpan kode ini (screenshot halaman ini). Kode dan No. HP diperlukan untuk mengecek status.</p>
        <dl style="display:grid;grid-template-columns:max-content 1fr;gap:6px 18px;margin:20px 0;font-size:15px">
            <dt class="muted">Nama</dt><dd style="margin:0">{{ $r->nama }}</dd>
            <dt class="muted">Rumah</dt><dd style="margin:0">{{ $r->rumah() }}</dd>
            <dt class="muted">No. HP</dt><dd style="margin:0">{{ $r->no_hp }}</dd>
        </dl>
        <div class="notice ok">Langkah berikutnya: siapkan simpanan pokok <strong>{{ rp($pokok) }}</strong>. Pengurus akan menghubungi Anda lewat WhatsApp.</div>
        <div style="display:flex;gap:12px;flex-wrap:wrap">
            @if ($waPengurus)<a class="btn btn-wa" href="{{ $waPengurus }}" target="_blank" rel="noopener">Kabari pengurus via WhatsApp</a>@endif
            <a class="btn btn-line" href="{{ route('daftar.status', ['kode' => $r->kode, 'no_hp' => $r->no_hp]) }}">Cek status</a>
        </div>
    </div>
    <aside class="panel">
        <h2>Setelah diterima</h2>
        <ol class="side-list">
            <li><b><x-icon name="check" /></b><span>Anda mendapat No. Anggota dan kartu anggota ber-QR.</span></li>
            <li><b><x-icon name="check" /></b><span>Login portal dengan No. HP + PIN untuk cek saldo dan ajukan pinjaman.</span></li>
        </ol>
    </aside>
</div>
@endsection
