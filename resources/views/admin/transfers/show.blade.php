@extends('layouts.app')
@section('title', 'Konfirmasi Transfer #'.$c->id)
@section('content')
<div class="page-head">
    <div><h1>Konfirmasi Transfer #{{ $c->id }}</h1><small>{{ $c->member->nama }} · {{ $c->member->no_anggota }} · pinjaman <a href="{{ route('admin.loans.show', $c->loan) }}">{{ $c->loan->no_pinjaman }}</a>
        · <span class="badge {{ $c->status === 'diterima' ? 'ok' : ($c->status === 'ditolak' ? 'bad' : 'warn') }}">{{ $c->statusLabel() }}</span></small></div>
    <a class="btn" href="{{ route('admin.transfers.index') }}">Kembali</a>
</div>
<div class="grid g2">
    <div class="card">
        <h2>Bukti Transfer</h2>
        @if ($c->buktiIsPdf())
            <p><a class="btn" href="{{ route('transfer.bukti', $c) }}" target="_blank" rel="noopener"><x-icon name="file" /> Buka PDF bukti transfer</a></p>
        @else
            <a href="{{ route('transfer.bukti', $c) }}" target="_blank" rel="noopener"><img src="{{ route('transfer.bukti', $c) }}" alt="Bukti transfer" style="max-width:100%;max-height:560px;border-radius:8px;border:1px solid var(--line)"></a>
            <small class="muted">Klik gambar untuk memperbesar.</small>
        @endif
    </div>
    <div>
        <div class="card">
            <h2>Detail</h2>
            <dl class="kv">
                <dt>Jumlah ditransfer</dt><dd><strong>{{ rp($c->jumlah_transfer) }}</strong></dd>
                <dt>Tagihan dipilih</dt><dd>{{ rp($c->jumlah_tagihan) }} ({{ $c->jumlah_angsuran }} angsuran)
                    @if ($c->jumlah_transfer !== $c->jumlah_tagihan)<span class="badge warn">selisih {{ rp($c->jumlah_transfer - $c->jumlah_tagihan) }}</span>@endif</dd>
                <dt>Tanggal transfer</dt><dd>{{ tgl($c->tanggal_transfer, 'd F Y') }}</dd>
                <dt>Ke rekening</dt><dd>{{ $c->rekening_tujuan }}</dd>
                <dt>Dari</dt><dd>{{ $c->bank_pengirim }} a.n. {{ $c->nama_pengirim }}</dd>
                <dt>Catatan</dt><dd>{{ $c->catatan ?: '-' }}</dd>
                <dt>Dikirim</dt><dd>{{ $c->created_at->format('d/m/Y H:i') }}</dd>
                @if ($c->status !== 'menunggu')
                    <dt>Diproses</dt><dd>{{ $c->diproses_at?->format('d/m/Y H:i') }} oleh {{ $c->pemroses?->name ?? '-' }}</dd>
                    @if ($c->status === 'ditolak')<dt>Alasan</dt><dd class="err">{{ $c->alasan_tolak }}</dd>@endif
                    @if ($c->status === 'diterima')<dt>Angsuran</dt><dd>ke-{{ $c->installments->pluck('angsuran_ke')->implode(', ') }}{{ $c->denda ? ' + denda '.rp($c->denda) : '' }}
                        <a class="btn sm" href="{{ route('slip.angsuran', ['ids' => $c->installments->pluck('id')->all()]) }}" target="_blank" rel="noopener"><x-icon name="receipt" /> Slip</a></dd>@endif
                @endif
            </dl>
            @if ($c->status !== 'menunggu' && ($link = wa_link($c->member->no_hp, \App\Services\PaymentService::pesanStatus($c))))
                <p style="margin-top:12px"><a class="btn sm wa" href="{{ $link }}" target="_blank" rel="noopener">Kabari anggota via WA</a></p>
            @endif
        </div>
        @if ($c->status === 'menunggu' && $c->loan->status === 'aktif' && $opsi)
        <div class="card">
            <h2>Terima Pembayaran</h2>
            <p class="muted">Pastikan dana <strong>{{ rp($c->jumlah_transfer) }}</strong> sudah masuk di mutasi rekening {{ $c->rekening_tujuan }}.</p>
            <form method="post" action="{{ route('admin.transfers.approve', $c) }}" class="stack" data-confirm="Terima transfer ini dan catat angsuran sebagai lunas?">
                @csrf
                <div class="grid g2">
                    <div class="field"><label>Catat sebagai</label><select name="jumlah_angsuran">@foreach ($opsi as $n => $tot)<option value="{{ $n }}" @selected($n === min($c->jumlah_angsuran, count($opsi)))>{{ $n }} angsuran — {{ rp($tot) }}</option>@endforeach</select></div>
                    <div class="field"><label>Denda (Rp)</label><input type="text" name="denda" value="0" data-rupiah inputmode="numeric"></div>
                </div>
                @include('partials.kas-select', ['name' => 'kas_account_id', 'label' => 'Dana masuk ke', 'selected' => $c->kasTujuanId()])
                <div><button class="btn primary"><x-icon name="check" /> Terima</button></div>
            </form>
            <hr style="border:0;border-top:1px solid var(--line);margin:16px 0">
            <form method="post" action="{{ route('admin.transfers.reject', $c) }}" class="stack" data-confirm="Tolak konfirmasi transfer ini?">
                @csrf
                <div class="field"><label>Alasan penolakan</label><input type="text" name="alasan" maxlength="300" placeholder="mis. Dana belum masuk di rekening / nominal kurang" required></div>
                <div><button class="btn danger">Tolak</button></div>
            </form>
        </div>
        @elseif ($c->status === 'menunggu')
            <div class="alert warn">Pinjaman ini sudah tidak berjalan (lunas/ditutup). Tolak konfirmasi ini dan hubungi anggota bila perlu pengembalian dana.</div>
            <form method="post" action="{{ route('admin.transfers.reject', $c) }}" class="actions">@csrf<input type="text" name="alasan" value="Pinjaman sudah lunas" required><button class="btn danger">Tolak</button></form>
        @endif
    </div>
</div>
@endsection
