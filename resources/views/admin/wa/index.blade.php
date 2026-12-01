@extends('layouts.app')
@section('title', 'WhatsApp Otomatis')
@section('content')
<div class="page-head">
    <div><h1>Pengingat WhatsApp Otomatis</h1><small>Mengirim pengingat jatuh tempo angsuran dan simpanan wajib bulanan ke anggota setiap pagi pukul 08.00 WIB, lewat gateway WhatsApp.</small></div>
    <form method="post" action="{{ route('admin.wa.run') }}" data-confirm="Kirim pengingat yang jatuh tempo sekarang?">@csrf<button class="btn primary">▶ Jalankan Sekarang</button></form>
</div>

<div class="grid g3" style="margin-bottom:18px">
    <div class="stat {{ ($v['aktif'] || $v['wajib_aktif']) ? 'brand' : '' }}"><div class="label">Status</div>
        <div class="value" style="font-size:1rem;line-height:1.5">Angsuran: {{ $v['aktif'] ? 'Aktif' : 'Nonaktif' }}<br>Simpanan wajib: {{ $v['wajib_aktif'] ? 'Aktif' : 'Nonaktif' }}</div>
        <div class="sub">{{ \App\Services\WhatsAppGateway::PROVIDERS[$v['provider']] ?? 'Mode uji' }}</div></div>
    <div class="stat"><div class="label">Akan dikirim bila dijalankan sekarang</div><div class="value">{{ $preview['nonaktif'] ? '-' : $preview['dilewati'] }}</div>
        <div class="sub">{{ $preview['nonaktif'] ? implode(' ', $preview['detail']) : ($preview['tanpa_hp'] ? $preview['tanpa_hp'].' angsuran dilewati (anggota tanpa no. HP)' : 'pesan pengingat') }}</div></div>
    <div class="stat"><div class="label">Jadwal otomatis</div><div class="value" style="font-size:1rem">Setiap hari 08.00 WIB</div>
        <div class="sub">{!! $tokenCron ? 'Aktif, dipicu GitHub Actions' : '<span style="color:var(--danger)">DEPLOY_TOKEN belum ada di .env server</span>' !!}</div></div>
</div>

<div class="grid g2">
<div class="card">
    <h2>Gateway &amp; Pengingat Angsuran</h2>
    <form method="post" action="{{ route('admin.wa.update') }}" class="stack">
        @csrf @method('put')
        <label class="check"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $v['aktif']))> <strong>Aktifkan pengingat jatuh tempo angsuran</strong></label>
        <div class="field"><label>Gateway WhatsApp</label>
            <select name="provider" id="provider">@foreach (\App\Services\WhatsAppGateway::PROVIDERS as $k => $label)<option value="{{ $k }}" @selected(old('provider', $v['provider']) === $k)>{{ $label }}</option>@endforeach</select>
            <div class="hint">Daftar akun di <a href="https://fonnte.com" target="_blank" rel="noopener">fonnte.com</a> atau <a href="https://wablas.com" target="_blank" rel="noopener">wablas.com</a>, sambungkan nomor WA koperasi (scan QR di dashboard mereka), lalu salin tokennya ke sini.</div></div>
        <div class="field"><label>Token API</label>
            <input type="password" name="token" autocomplete="off" placeholder="{{ $tokenMask ?: 'tempel token dari dashboard gateway' }}">
            <div class="hint">{{ $tokenMask ? 'Token tersimpan ('.$tokenMask.'). Kosongkan bila tidak ingin mengganti.' : 'Disimpan terenkripsi.' }}</div>
            @if ($tokenMask)<label class="check" style="margin-top:4px"><input type="checkbox" name="hapus_token" value="1"> Hapus token</label>@endif
        </div>
        <div class="field" id="url-wrap"><label>Alamat server Wablas</label><input type="url" name="url" value="{{ old('url', $v['url']) }}" placeholder="https://jogja.wablas.com"><div class="hint">Lihat di dashboard Wablas (berbeda per akun).</div></div>
        <div class="grid g2">
            <div class="field"><label>Kirim H-berapa sebelum jatuh tempo</label><input type="text" name="hari" value="{{ old('hari', $v['hari']) }}" placeholder="3,0"><div class="hint">Dipisah koma. <code>3,0</code> = 3 hari sebelumnya dan pada hari H.</div></div>
            <div class="field"><label>Ulangi bila terlambat tiap (hari)</label><input type="number" name="ulang" value="{{ old('ulang', $v['ulang']) }}" min="0" max="30"><div class="hint">0 = kirim sekali saja saat terlambat.</div></div>
        </div>
        <div class="field"><label>Isi pesan</label><textarea name="template" rows="10" style="font-family:ui-monospace,Consolas,monospace;font-size:13px">{{ old('template', $v['template']) }}</textarea>
            <div class="hint">Kode yang bisa dipakai: <code>{nama}</code> <code>{no_anggota}</code> <code>{status}</code> <code>{no_pinjaman}</code> <code>{angsuran_ke}</code> <code>{tenor}</code> <code>{jumlah}</code> <code>{jatuh_tempo}</code> <code>{sisa_tagihan}</code> <code>{koperasi}</code></div></div>
        <div><button class="btn primary">Simpan</button></div>
    </form>
</div>
<div>
    <div class="card">
        <h2>Pengingat Simpanan Wajib Bulanan</h2>
        <form method="post" action="{{ route('admin.wa.wajib.update') }}" class="stack">
            @csrf @method('put')
            <label class="check"><input type="checkbox" name="wajib_aktif" value="1" @checked(old('wajib_aktif', $v['wajib_aktif']))> <strong>Aktifkan pengingat simpanan wajib</strong></label>
            <p class="muted" style="margin:0">Dikirim ke anggota aktif yang simpanan wajib bulan berjalan ({{ rp($nominalWajib) }}) belum tercatat. Nominal diatur di menu Pengaturan.</p>
            <div class="grid g2">
                <div class="field"><label>Kirim mulai tanggal</label><input type="number" name="wajib_tanggal" value="{{ old('wajib_tanggal', $v['wajib_tanggal']) }}" min="1" max="28" required><div class="hint">Setiap bulan, mis. 5.</div></div>
                <div class="field"><label>Pengingat kedua tanggal</label><input type="number" name="wajib_ulang" value="{{ old('wajib_ulang', $v['wajib_ulang']) }}" min="0" max="28" required><div class="hint">Bila masih belum bayar. 0 = tidak ada.</div></div>
            </div>
            <div class="field"><label>Isi pesan</label><textarea name="wajib_template" rows="8" style="font-family:ui-monospace,Consolas,monospace;font-size:13px">{{ old('wajib_template', $v['wajib_template']) }}</textarea>
                <div class="hint">Kode: <code>{nama}</code> <code>{no_anggota}</code> <code>{periode}</code> <code>{nominal}</code> <code>{tunggakan}</code> <code>{jumlah_bulan}</code> <code>{total}</code> <code>{koperasi}</code>. <code>{tunggakan}</code> otomatis berisi rincian bila ada bulan sebelumnya yang belum dibayar.</div></div>
            <div><button class="btn primary">Simpan</button></div>
        </form>
    </div>
    <div class="card">
        <h2>Kirim Pesan Uji</h2>
        <p class="muted">Simpan pengaturan dulu, lalu kirim pesan uji ke nomor Anda sendiri.</p>
        <form method="post" action="{{ route('admin.wa.test') }}" class="actions">
            @csrf<input type="text" name="no_hp" placeholder="08xxxxxxxxxx" inputmode="tel" required style="max-width:220px"><button class="btn">Kirim Uji</button>
        </form>
    </div>
    <div class="card">
        <h2>Cara Kerja</h2>
        <ul class="muted" style="padding-left:18px;margin:0">
            <li>Setiap pagi sistem memeriksa angsuran yang belum dibayar dari pinjaman berjalan.</li>
            <li>Tiap jenis pengingat (H-3, hari H, terlambat) hanya dikirim <strong>sekali</strong> per angsuran, walaupun proses dijalankan berulang.</li>
            <li>Pengingat simpanan wajib dikirim sekali pada tanggal pertama dan sekali pada tanggal kedua tiap bulan, hanya ke yang belum membayar bulan itu.</li>
            <li>Angsuran yang sudah dibayar tidak akan diingatkan lagi.</li>
            <li>Anggota tanpa no. HP dilewati. Lengkapi no. HP di data anggota.</li>
            <li>Pesan gagal (mis. kuota habis) akan dicoba lagi pada proses berikutnya.</li>
            <li>Gunakan nomor WA khusus koperasi dan jangan kirim berlebihan agar nomor tidak diblokir WhatsApp.</li>
        </ul>
    </div>
</div>
</div>

<div class="card">
    <h2>Riwayat Pesan</h2>
    <div class="tabs">@foreach (['' => 'Semua', 'terkirim' => 'Terkirim', 'gagal' => 'Gagal', 'uji' => 'Mode uji'] as $k => $label)<a href="{{ route('admin.wa.index', array_filter(['status' => $k])) }}" @class(['on' => (string) $status === $k])>{{ $label }}</a>@endforeach</div>
    <div class="table-wrap"><table>
        <thead><tr><th>Waktu</th><th>Anggota</th><th>Jenis</th><th>No. HP</th><th>Status</th><th>Pesan</th></tr></thead>
        <tbody>@forelse ($messages as $msg)
            <tr>
                <td>{{ $msg->created_at?->format('d/m/Y H:i') }}</td>
                <td>{{ $msg->member?->nama ?? '-' }}</td>
                <td>{{ $msg->jenisLabel() }}</td>
                <td>{{ $msg->no_hp }}</td>
                <td><span class="badge {{ $msg->status === 'terkirim' ? 'ok' : ($msg->status === 'gagal' ? 'bad' : 'info') }}" title="{{ $msg->respons }}">{{ ucfirst($msg->status) }}</span></td>
                <td><details><summary class="muted" style="cursor:pointer">{{ \Illuminate\Support\Str::limit(str_replace("\n", ' ', $msg->pesan), 60) }}</summary><div style="white-space:pre-line;font-size:13px;margin-top:6px">{{ $msg->pesan }}</div>@if ($msg->status === 'gagal')<div class="err">{{ \Illuminate\Support\Str::limit($msg->respons, 200) }}</div>@endif</details></td>
            </tr>
        @empty<tr><td colspan="6" class="empty">Belum ada pesan.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $messages->links() }}
</div>
@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function () { var p = document.getElementById('provider'), w = document.getElementById('url-wrap');
  var f = function () { w.style.display = p.value === 'wablas' ? '' : 'none'; }; p.addEventListener('change', f); f(); })();
</script>
@endpush
@endsection
