@extends('layouts.app')
@section('title', $loan->no_pinjaman ?? 'Pengajuan Pinjaman')
@section('content')
@php($m = $loan->member)
<div class="page-head">
    <div><h1>{{ $loan->no_pinjaman ?? 'Pengajuan Pinjaman #'.$loan->id }}</h1>
        <small><a href="{{ route('admin.members.show', $m) }}">{{ $m->nama }}</a> · {{ $m->no_anggota }} · {{ $m->rumah() }} · <span class="badge {{ $loan->status }}">{{ $loan->statusLabel() }}</span></small></div>
    <button class="btn no-print" data-print>Cetak</button>
</div>

@if (session('bukti_angsuran'))
    @php($paid = $loan->installments->whereIn('id', session('bukti_angsuran')))
    @php($pesan = "Bukti Pembayaran Angsuran\n".setting('nama_koperasi')."\n\nNama: {$m->nama} ({$m->no_anggota})\nPinjaman: {$loan->no_pinjaman}\nAngsuran ke: ".$paid->pluck('angsuran_ke')->implode(', ')." dari {$loan->tenor}\nTanggal: ".tgl($paid->first()?->tanggal_bayar, 'd F Y')."\nJumlah: ".rp($paid->sum(fn ($i) => $i->jumlah() + $i->denda)).($paid->sum('denda') ? ' (termasuk denda '.rp($paid->sum('denda')).')' : '')."\nSisa tagihan: ".rp($loan->sisaTagihan())."\n\nTerima kasih.")
    @if ($link = wa_link($m->no_hp, $pesan))
        <div class="alert success">Kirim bukti pembayaran: <a class="btn sm wa" href="{{ $link }}" target="_blank" rel="noopener">Kirim via WhatsApp</a>
            <a class="btn sm" href="{{ route('slip.angsuran', ['ids' => session('bukti_angsuran'), 'print' => 1]) }}" target="_blank" rel="noopener"><x-icon name="receipt" /> Cetak slip</a></div>
    @else
        <div class="alert success">Pembayaran tersimpan. <a class="btn sm" href="{{ route('slip.angsuran', ['ids' => session('bukti_angsuran'), 'print' => 1]) }}" target="_blank" rel="noopener"><x-icon name="receipt" /> Cetak slip</a></div>
    @endif
@endif

<div class="grid g4" style="margin-bottom:18px">
    <div class="stat"><div class="label">Pokok Pinjaman</div><div class="value">{{ rp($loan->pokok) }}</div><div class="sub">bunga {{ $loan->bunga_persen }}%/bln flat · {{ $loan->tenor }} bln</div></div>
    <div class="stat"><div class="label">Angsuran / bulan</div><div class="value">{{ rp(intdiv($loan->pokok, $loan->tenor) + $loan->bungaPerBulan()) }}</div><div class="sub">pokok {{ rp(intdiv($loan->pokok, $loan->tenor)) }} + bunga {{ rp($loan->bungaPerBulan()) }}</div></div>
    <div class="stat"><div class="label">Biaya Admin</div><div class="value">{{ rp($loan->biaya_admin) }}</div><div class="sub">dana diterima {{ rp($loan->pokok - $loan->biaya_admin) }}</div></div>
    <div class="stat brand"><div class="label">Sisa Tagihan</div><div class="value">{{ $loan->status === 'aktif' ? rp($loan->sisaTagihan()) : ($loan->status === 'lunas' ? 'Lunas' : '-') }}</div><div class="sub">sisa pokok {{ rp($loan->sisaPokok()) }}</div></div>
</div>

<div class="grid g2">
    <div class="card">
        <h2>Detail</h2>
        <dl class="kv">
            <dt>Tujuan</dt><dd>{{ $loan->tujuan ?: '-' }}</dd>
            <dt>Diajukan</dt><dd>{{ tgl($loan->tanggal_pengajuan) }}</dd>
            <dt>Dicairkan</dt><dd>{{ tgl($loan->tanggal_cair) }}</dd>
            @if ($loan->tanggal_lunas)<dt>Lunas</dt><dd>{{ tgl($loan->tanggal_lunas) }}</dd>@endif
            <dt>Total kewajiban</dt><dd>{{ rp($loan->totalKewajiban()) }}</dd>
            <dt>Simpanan anggota</dt><dd>{{ rp($saldo['total']) }}</dd>
            @if ($loan->catatan)<dt>Catatan</dt><dd>{{ $loan->catatan }}</dd>@endif
        </dl>
        @if ($aktifLain->isNotEmpty())
            <div class="alert warn" style="margin-top:12px">Anggota ini masih punya {{ $aktifLain->count() }} pinjaman berjalan lain (sisa {{ rp($aktifLain->sum(fn ($x) => $x->sisaTagihan())) }}).</div>
        @endif
    </div>

    <div class="card no-print">
        @if ($loan->status === 'pengajuan')
            <h2>Proses Pengajuan</h2>
            <form method="post" action="{{ route('admin.loans.approve', $loan) }}" class="stack" data-confirm="Setujui dan cairkan pinjaman {{ rp($loan->pokok) }}?">
                @csrf
                <div class="field"><label>Tanggal pencairan</label><input type="date" name="tanggal_cair" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></div>
                @include('partials.kas-select', ['name' => 'kas_account_id', 'label' => 'Dicairkan dari'])
                <button class="btn primary">Setujui &amp; Cairkan</button>
            </form>
            <hr style="border:0;border-top:1px solid var(--line);margin:16px 0">
            <form method="post" action="{{ route('admin.loans.reject', $loan) }}" class="stack" data-confirm="Tolak pengajuan ini?">
                @csrf
                <div class="field"><label>Alasan penolakan</label><input type="text" name="catatan" maxlength="500"></div>
                <button class="btn danger">Tolak</button>
            </form>
        @elseif ($loan->status === 'aktif' && ($next = $loan->angsuranBerikutnya()))
            <h2>Terima Pembayaran Angsuran</h2>
            <p>Angsuran berikutnya: <strong>ke-{{ $next->angsuran_ke }}</strong>, jatuh tempo {{ tgl($next->jatuh_tempo) }}
                @if ($next->isTerlambat())<span class="badge bad">terlambat</span>@endif — {{ rp($next->jumlah()) }}</p>
            <form method="post" action="{{ route('admin.loans.pay', $loan) }}" class="stack" data-confirm="Catat pembayaran angsuran?">
                @csrf
                <div class="grid g3">
                    <div class="field"><label>Jumlah angsuran</label>
                        <select name="jumlah_angsuran">@for ($n = 1; $n <= $loan->installments->whereNull('tanggal_bayar')->count(); $n++)<option value="{{ $n }}">{{ $n }}x{{ $n === $loan->installments->whereNull('tanggal_bayar')->count() ? ' (lunasi)' : '' }}</option>@endfor</select></div>
                    <div class="field"><label>Tanggal bayar</label><input type="date" name="tanggal" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></div>
                    <div class="field"><label>Denda (Rp)</label><input type="text" name="denda" value="0" data-rupiah inputmode="numeric"></div>
                </div>
                @include('partials.kas-select', ['name' => 'kas_account_id', 'label' => 'Diterima di', 'hint' => 'Pilih rekening bank bila angsuran dibayar lewat transfer.'])
                <button class="btn primary">Catat Pembayaran</button>
            </form>
        @else
            <h2>Status</h2><p>{{ $loan->statusLabel() }}.</p>
        @endif
    </div>
</div>

<div class="card">
    <h2>{{ $preview ? 'Perkiraan Jadwal Angsuran (jika dicairkan hari ini)' : 'Jadwal Angsuran' }}</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Ke</th><th>Jatuh Tempo</th><th class="num">Pokok</th><th class="num">Bunga</th><th class="num">Jumlah</th><th class="num">Denda</th><th>Dibayar</th>@if (! $preview)<th class="no-print"></th>@endif</tr></thead>
        <tbody>
        @if ($preview)
            @foreach ($preview as $r)
                <tr><td>{{ $r['angsuran_ke'] }}</td><td>{{ tgl($r['jatuh_tempo']) }}</td><td class="num">{{ rp($r['pokok']) }}</td><td class="num">{{ rp($r['bunga']) }}</td><td class="num">{{ rp($r['pokok'] + $r['bunga']) }}</td><td></td><td></td></tr>
            @endforeach
        @else
            @php($lastPaid = $loan->installments->whereNotNull('tanggal_bayar')->max('angsuran_ke'))
            @forelse ($loan->installments as $i)
                <tr>
                    <td>{{ $i->angsuran_ke }}</td>
                    <td>{{ tgl($i->jatuh_tempo) }}</td>
                    <td class="num">{{ rp($i->pokok) }}</td>
                    <td class="num">{{ rp($i->bunga) }}</td>
                    <td class="num">{{ rp($i->jumlah()) }}</td>
                    <td class="num">{{ $i->denda ? rp($i->denda) : '' }}</td>
                    <td>@if ($i->isLunas())<span class="badge ok">{{ tgl($i->tanggal_bayar) }}</span>@if ($i->metode === 'transfer') <span class="badge info">{!! $i->payment_confirmation_id ? '<a href="'.route('admin.transfers.show', $i->payment_confirmation_id).'">transfer</a>' : 'transfer' !!}</span>@endif @elseif ($i->isTerlambat())<span class="badge bad">Terlambat</span>@else<span class="badge">Belum</span>@endif</td>
                    @if (! $preview)
                        <td class="no-print">@if ($i->isLunas())<a class="btn sm" href="{{ route('slip.angsuran', ['ids' => [$i->id]]) }}" target="_blank" rel="noopener" title="Cetak slip" aria-label="Cetak slip"><x-icon name="receipt" /></a>@endif
                            @if (auth()->user()->isAdmin() && $i->isLunas() && $i->angsuran_ke === $lastPaid)
                            <form method="post" action="{{ route('admin.installments.cancel', $i) }}" data-confirm="Batalkan pembayaran angsuran ke-{{ $i->angsuran_ke }}?">@csrf<button class="btn link danger sm">Batalkan</button></form>
                        @endif</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Belum ada jadwal.</td></tr>
            @endforelse
        @endif
        </tbody>
        @unless ($preview)
            <tfoot><tr><td colspan="2">Total</td><td class="num">{{ rp($loan->installments->sum('pokok')) }}</td><td class="num">{{ rp($loan->installments->sum('bunga')) }}</td><td class="num">{{ rp($loan->installments->sum(fn ($i) => $i->jumlah())) }}</td><td class="num">{{ rp($loan->installments->sum('denda')) }}</td><td colspan="2"></td></tr></tfoot>
        @endunless
    </table></div>
</div>
@endsection
