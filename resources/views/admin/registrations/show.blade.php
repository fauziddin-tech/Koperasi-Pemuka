@extends('layouts.app')
@section('title', 'Pendaftaran '.$r->kode)
@section('content')
<div class="page-head">
    <div><h1>Pendaftaran {{ $r->kode }}</h1><small>{{ $r->nama }} · masuk {{ $r->created_at->format('d/m/Y H:i') }}
        · <span class="badge {{ $r->status === 'diterima' ? 'ok' : ($r->status === 'ditolak' ? 'bad' : 'warn') }}">{{ $r->statusLabel() }}</span></small></div>
    <a class="btn" href="{{ route('admin.registrations.index') }}">Kembali</a>
</div>
<div class="grid g2">
    <div>
        <div class="card">
            <h2>Data Pendaftar</h2>
            <dl class="kv">
                <dt>Nama</dt><dd><strong>{{ $r->nama }}</strong></dd>
                <dt>NIK</dt><dd>{{ $r->nik ?: '-' }}</dd>
                <dt>Rumah</dt><dd>{{ $r->rumah() }}</dd>
                <dt>No. HP</dt><dd>{{ $r->no_hp }} @if ($wa = wa_link($r->no_hp, 'Assalamualaikum Bapak/Ibu '.$r->nama.', kami dari pengurus '.setting('nama_koperasi').' terkait pendaftaran anggota (kode '.$r->kode.').'))<a class="btn sm wa" href="{{ $wa }}" target="_blank" rel="noopener">Chat WA</a>@endif</dd>
                <dt>Alamat</dt><dd>{{ $r->alamat ?: '-' }}</dd>
                <dt>Pesan</dt><dd>{{ $r->catatan ?: '-' }}</dd>
                @if ($r->status !== 'menunggu')
                    <dt>Diproses</dt><dd>{{ $r->diproses_at?->format('d/m/Y H:i') }} oleh {{ $r->pemroses?->name ?? '-' }}</dd>
                    @if ($r->status === 'ditolak')<dt>Alasan</dt><dd class="err">{{ $r->alasan_tolak }}</dd>@endif
                    @if ($r->member)<dt>Anggota</dt><dd><a href="{{ route('admin.members.show', $r->member) }}">{{ $r->member->no_anggota }} · {{ $r->member->nama }}</a></dd>@endif
                @endif
            </dl>
            @if ($r->status === 'ditolak' && ($link = wa_link($r->no_hp, \App\Services\RegistrationService::pesanStatus($r))))
                <p style="margin-top:12px"><a class="btn sm wa" href="{{ $link }}" target="_blank" rel="noopener">Kabari pendaftar via WA</a></p>
            @endif
        </div>
        @if ($duplikat && $duplikat->isNotEmpty())
            <div class="alert warn">
                <strong>Periksa kemungkinan data ganda.</strong> Anggota dengan No. HP / NIK / rumah yang sama:
                <ul>@foreach ($duplikat as $m)<li><a href="{{ route('admin.members.show', $m) }}">{{ $m->no_anggota }} · {{ $m->nama }}</a> ({{ $m->rumah() }}, {{ $m->no_hp ?: 'tanpa HP' }}, {{ $m->status }})</li>@endforeach</ul>
            </div>
        @endif
        @if ($serupa->isNotEmpty())
            <div class="alert warn">
                <strong>Ada pengajuan lain dengan No. HP / NIK yang sama</strong> (mungkin terkirim dua kali). Terima salah satu, tolak sisanya:
                <ul>@foreach ($serupa as $s)<li><a href="{{ route('admin.registrations.show', $s) }}">{{ $s->kode }}</a> · {{ $s->nama }} · {{ $s->created_at->format('d/m/Y H:i') }}</li>@endforeach</ul>
            </div>
        @endif
    </div>
    @if ($r->status === 'menunggu')
    <div class="card">
        <h2>Terima sebagai Anggota</h2>
        <form method="post" action="{{ route('admin.registrations.approve', $r) }}" class="stack" data-confirm="Terima {{ $r->nama }} sebagai anggota?">
            @csrf
            <div class="grid g2">
                <div class="field"><label>No. Anggota</label><input type="text" name="no_anggota" value="{{ old('no_anggota', $noAnggota) }}" required>@error('no_anggota')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>Tanggal masuk</label><input type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', today()->toDateString()) }}" required></div>
            </div>
            <label class="check"><input type="checkbox" name="bayar_pokok" value="1" @checked(old('bayar_pokok', true)) data-toggle-kas> Simpanan pokok {{ rp($pokok) }} sudah dibayar, catat sekarang</label>
            <div id="kas-pokok">@include('partials.kas-select', ['name' => 'kas_account_id', 'label' => 'Simpanan pokok diterima di'])</div>
            <label class="check"><input type="checkbox" name="buat_akun" value="1" @checked(old('buat_akun', true))> Buatkan akun portal (login No. HP + PIN)</label>
            <div><button class="btn primary"><x-icon name="check" /> Terima</button></div>
        </form>
        <hr style="border:0;border-top:1px solid var(--line);margin:16px 0">
        <form method="post" action="{{ route('admin.registrations.reject', $r) }}" class="stack" data-confirm="Tolak pendaftaran ini?">
            @csrf
            <div class="field"><label>Alasan penolakan</label><input type="text" name="alasan" maxlength="300" placeholder="mis. Bukan warga perumahan / data tidak lengkap" required>@error('alasan')<div class="err">{{ $message }}</div>@enderror</div>
            <div><button class="btn danger">Tolak</button></div>
        </form>
    </div>
    <script nonce="{{ csp_nonce() }}">
    (function () {
        var c = document.querySelector('[data-toggle-kas]'), k = document.getElementById('kas-pokok');
        function s() { k.style.display = c.checked ? '' : 'none'; }
        c.addEventListener('change', s); s();
    })();
    </script>
    @endif
</div>
@endsection
