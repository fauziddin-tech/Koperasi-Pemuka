@extends('layouts.app')
@section('title', $member->nama)
@section('content')
<div class="page-head">
    <div><h1>{{ $member->nama }}</h1><small>{{ $member->no_anggota }} · {{ $member->rumah() }} · <span class="badge {{ $member->status }}">{{ ucfirst($member->status) }}</span></small></div>
    <div class="actions">
        @if ($member->status === 'aktif')
            <a class="btn primary" href="{{ route('admin.savings.create', ['member_id' => $member->id]) }}">+ Setoran</a>
            <a class="btn" href="{{ route('admin.loans.create', ['member_id' => $member->id]) }}">+ Pinjaman</a>
        @endif
        <a class="btn" href="{{ route('admin.savings.create', ['member_id' => $member->id, 'tipe' => 'tarik']) }}">Penarikan</a>
        <a class="btn" href="{{ route('admin.cards.print', ['ids' => [$member->id]]) }}"><x-icon name="id-card" /> Cetak Kartu</a>
        <a class="btn" href="{{ route('admin.members.edit', $member) }}">Ubah</a>
    </div>
</div>

@if (session('bukti_saving') && ($s = $member->savings()->find(session('bukti_saving'))))
    @php($pesan = "Bukti {$s->jenisLabel()}\n".setting('nama_koperasi')."\n\nNama: {$member->nama} ({$member->no_anggota})\nTanggal: ".tgl($s->tanggal, 'd F Y')."\nJenis: ".($s->tipe === 'setor' ? 'Setoran' : 'Penarikan')." {$s->jenisLabel()}".($s->periode ? " periode {$s->periode}" : '')."\nJumlah: ".rp($s->jumlah)."\nSaldo {$s->jenisLabel()}: ".rp($saldo[$s->jenis])."\nTotal simpanan: ".rp($saldo['total'])."\n\nTerima kasih.")
    @if ($link = wa_link($member->no_hp, $pesan))
        <div class="alert success">Kirim bukti transaksi ke anggota: <a class="btn sm wa" href="{{ $link }}" target="_blank" rel="noopener">Kirim via WhatsApp</a>
            <a class="btn sm" href="{{ route('slip.simpanan', [$s, 'print' => 1]) }}" target="_blank" rel="noopener"><x-icon name="receipt" /> Cetak slip</a></div>
    @else
        <div class="alert success">Transaksi tersimpan. <a class="btn sm" href="{{ route('slip.simpanan', [$s, 'print' => 1]) }}" target="_blank" rel="noopener"><x-icon name="receipt" /> Cetak slip</a></div>
    @endif
@endif

<div class="grid g4" style="margin-bottom:18px">
    <div class="stat brand"><div class="label">Total Simpanan</div><div class="value">{{ rp($saldo['total']) }}</div></div>
    <div class="stat"><div class="label">Simpanan Pokok</div><div class="value">{{ rp($saldo['pokok']) }}</div></div>
    <div class="stat"><div class="label">Simpanan Wajib</div><div class="value">{{ rp($saldo['wajib']) }}</div></div>
    <div class="stat"><div class="label">Simpanan Sukarela</div><div class="value">{{ rp($saldo['sukarela']) }}</div></div>
</div>

<div class="grid g2">
    <div class="card">
        <h2>Data Anggota</h2>
        <dl class="kv">
            <dt>No. Anggota</dt><dd>{{ $member->no_anggota }}</dd>
            <dt>Rumah</dt><dd>{{ $member->rumah() }}</dd>
            <dt>No. HP</dt><dd>{{ $member->no_hp ?: '-' }}</dd>
            <dt>NIK</dt><dd>{{ $member->nik ?: '-' }}</dd>
            <dt>Masuk</dt><dd>{{ tgl($member->tanggal_masuk) }}</dd>
            @if ($member->tanggal_keluar)<dt>Keluar</dt><dd>{{ tgl($member->tanggal_keluar) }}</dd>@endif
            <dt>Catatan</dt><dd>{{ $member->alamat ?: '-' }}</dd>
        </dl>
    </div>
    <div class="card">
        <h2>Foto Anggota</h2>
        @include('partials.foto-upload', ['member' => $member])
    </div>
</div>
<div class="grid g2">
    <div class="card">
        <h2>Akun Portal</h2>
        @if ($member->user)
            <p>Login: <span class="secret">{{ $member->user->username }}</span>
               <span class="badge {{ $member->user->is_active ? 'ok' : 'bad' }}">{{ $member->user->is_active ? 'Aktif' : 'Nonaktif' }}</span></p>
        @else
            <p class="muted">Anggota belum punya akun untuk login ke portal.</p>
            @unless ($member->no_hp)<p class="muted" style="font-size:13px">Isi No. HP anggota dulu agar bisa login memakai No. HP. Tanpa No. HP, login memakai No. Anggota.</p>@endunless
        @endif
        <form method="post" action="{{ route('admin.members.akun', $member) }}" data-confirm="{{ $member->user ? 'Buat PIN baru untuk anggota ini? PIN lama tidak berlaku lagi.' : 'Buat akun portal untuk anggota ini?' }}" style="display:inline">
            @csrf <button class="btn sm">{{ $member->user ? 'Reset PIN' : 'Buat Akun' }}</button>
        </form>
        @if ($member->status === 'aktif')
            <hr style="border:0;border-top:1px solid var(--line);margin:16px 0">
            <form method="post" action="{{ route('admin.members.keluar', $member) }}" data-confirm="Tandai anggota ini KELUAR dari koperasi? Akun portal akan dinonaktifkan.">
                @csrf <button class="btn sm danger">Proses Anggota Keluar</button>
            </form>
        @endif
    </div>
</div>

<div class="card">
    <h2>Pinjaman</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>No.</th><th>Tanggal</th><th class="num">Pokok</th><th>Tenor</th><th class="num">Sisa Tagihan</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($member->loans as $l)
            <tr><td><a href="{{ route('admin.loans.show', $l) }}">{{ $l->no_pinjaman ?? 'Pengajuan #'.$l->id }}</a></td>
                <td>{{ tgl($l->tanggal_cair ?? $l->tanggal_pengajuan) }}</td><td class="num">{{ rp($l->pokok) }}</td><td>{{ $l->tenor }} bln</td>
                <td class="num">{{ $l->status === 'aktif' ? rp($l->sisaTagihan()) : '-' }}</td>
                <td><span class="badge {{ $l->status }}">{{ $l->statusLabel() }}</span></td></tr>
        @empty
            <tr><td colspan="6" class="empty">Belum ada pinjaman.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

<div class="card">
    <h2>Riwayat Simpanan <small>(50 terakhir)</small></h2>
    @include('admin.savings._table', ['savings' => $riwayat, 'showMember' => false])
    <a href="{{ route('admin.savings.index', ['member_id' => $member->id]) }}">Lihat semua →</a>
</div>
@endsection
