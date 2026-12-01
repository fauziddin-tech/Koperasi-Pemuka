@extends('layouts.app')
@section('title', 'Laporan RAT '.$tahun)
@section('content')
@php($n = $neraca['ini'])
@php($nl = $neraca['lalu'])
@php($hu = $hasil_usaha['ini'])
@php($hl = $hasil_usaha['lalu'])
@php($bendahara = \App\Models\User::where('role', 'bendahara')->where('is_active', true)->orderBy('id')->value('name'))
<style>
    .rat h2 { display: flex; gap: 10px; align-items: baseline; }
    .rat h2 .no { color: var(--brand); }
    .rat table td.num, .rat table th.num { width: 160px; }
    .rat .sub td:first-child { padding-left: 26px; }
    .rat tr.total td { font-weight: 700; border-top: 2px solid var(--line); }
    .rat .cover { text-align: center; padding: 28px 12px; }
    .rat .cover img { max-height: 110px; max-width: 220px; object-fit: contain; }
    .rat .cover h1 { font-size: 1.6rem; margin: 14px 0 4px; letter-spacing: .02em; }
    .rat .ok { color: var(--brand); } .rat .bad { color: var(--danger); }
    .ttd-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; text-align: center; margin-top: 10px; }
    .ttd-grid .space { height: 64px; display: flex; align-items: center; justify-content: center; }
    .ttd-grid .space img { max-height: 60px; max-width: 180px; object-fit: contain; }
    .ttd-grid .nama { font-weight: 700; border-top: 1px solid var(--ink); padding-top: 4px; margin: 0 14px; }
    @media (max-width: 700px) { .ttd-grid { grid-template-columns: 1fr; } }
    @media print {
        .rat .card { page-break-inside: avoid; margin-bottom: 14px; }
        .rat .break { page-break-before: always; }
        .rat .cover { min-height: 90vh; display: flex; flex-direction: column; justify-content: center; }
        .rat table { font-size: 11px; } .rat th, .rat td { padding: 5px 8px; }
    }
</style>

<div class="page-head no-print">
    <div><h1>Laporan RAT Tahunan</h1><small>Laporan pertanggungjawaban pengurus untuk Rapat Anggota Tahunan. Semua angka dihitung otomatis dari transaksi.</small></div>
    <div class="actions">
        <form method="get" class="actions" style="margin:0">
            <select name="tahun" onchange="this.form.submit()" style="width:auto">@foreach ($tahunPilihan as $t)<option value="{{ $t }}" @selected($t === $tahun)>Tahun buku {{ $t }}</option>@endforeach</select>
        </form>
        <button class="btn primary" onclick="window.print()">🖨 Cetak / PDF</button>
    </div>
</div>
@if ($akhir->isFuture())
    <div class="alert warn no-print">Tahun buku {{ $tahun }} belum berakhir. Angka per hari ini dan masih akan berubah sampai 31 Desember {{ $tahun }}.</div>
@endif

<div class="rat">
    <div class="card cover">
        @if ($logo = logo_url())<img src="{{ $logo }}" alt="Logo">@endif
        <h1>LAPORAN PERTANGGUNGJAWABAN PENGURUS</h1>
        <div style="font-size:1.1rem">RAPAT ANGGOTA TAHUNAN</div>
        <div style="font-size:1.25rem;font-weight:700;margin-top:6px">TAHUN BUKU {{ $tahun }}</div>
        <p style="margin-top:24px"><strong>{{ setting('nama_koperasi') }}</strong><br><span class="muted">{{ setting('alamat_koperasi') }}</span></p>
        <p class="muted">Periode {{ tgl($awal, 'd F Y') }} – {{ tgl($akhir, 'd F Y') }}</p>
    </div>

    <div class="card break">
        <h2><span class="no">I.</span> Ringkasan</h2>
        <div class="grid g4">
            <div class="stat brand"><div class="label">SHU Tahun {{ $tahun }}</div><div class="value">{{ rp($hu['shu']) }}</div><div class="sub">tahun lalu {{ rp($hl['shu']) }}</div></div>
            <div class="stat"><div class="label">Total Aset</div><div class="value">{{ rp($n['total_aktiva']) }}</div><div class="sub">tahun lalu {{ rp($nl['total_aktiva']) }}</div></div>
            <div class="stat"><div class="label">Total Simpanan Anggota</div><div class="value">{{ rp(array_sum($n['simpanan'])) }}</div><div class="sub">tahun lalu {{ rp(array_sum($nl['simpanan'])) }}</div></div>
            <div class="stat"><div class="label">Anggota Aktif 31/12</div><div class="value">{{ $anggota['akhir'] }}</div><div class="sub">+{{ $anggota['masuk'] }} masuk, −{{ $anggota['keluar'] }} keluar</div></div>
        </div>
    </div>

    <div class="card">
        <h2><span class="no">II.</span> Keanggotaan</h2>
        <div class="grid g2">
            <table><tbody>
                <tr><td>Anggota per 1 Januari {{ $tahun }}</td><td class="num">{{ $anggota['awal'] }}</td></tr>
                <tr><td>Anggota masuk</td><td class="num ok">+{{ $anggota['masuk'] }}</td></tr>
                <tr><td>Anggota keluar</td><td class="num bad">−{{ $anggota['keluar'] }}</td></tr>
                <tr class="total"><td>Anggota per 31 Desember {{ $tahun }}</td><td class="num">{{ $anggota['akhir'] }}</td></tr>
            </tbody></table>
            <table><thead><tr><th>Blok</th><th class="num">Jumlah anggota</th></tr></thead><tbody>
                @forelse ($anggota['per_blok'] as $blok => $jml)<tr><td>{{ $blok }}</td><td class="num">{{ $jml }}</td></tr>@empty<tr><td colspan="2" class="empty">-</td></tr>@endforelse
            </tbody></table>
        </div>
    </div>

    <div class="card break">
        <h2><span class="no">III.</span> Neraca per 31 Desember {{ $tahun }}</h2>
        <table>
            <thead><tr><th>Pos</th><th class="num">{{ $tahun }}</th><th class="num">{{ $tahun - 1 }}</th></tr></thead>
            <tbody>
                <tr><td colspan="3"><strong>AKTIVA</strong></td></tr>
                <tr class="sub"><td>Kas Tunai</td><td class="num">{{ rp($n['kas_tunai']) }}</td><td class="num">{{ rp($nl['kas_tunai']) }}</td></tr>
                <tr class="sub"><td>Bank / e-wallet</td><td class="num">{{ rp($n['kas_bank']) }}</td><td class="num">{{ rp($nl['kas_bank']) }}</td></tr>
                <tr class="sub"><td>Piutang Pinjaman Anggota</td><td class="num">{{ rp($n['piutang']) }}</td><td class="num">{{ rp($nl['piutang']) }}</td></tr>
                @if ($n['aset']['harga'] || $nl['aset']['harga'])
                    <tr class="sub"><td>Inventaris (harga perolehan)</td><td class="num">{{ rp($n['aset']['harga']) }}</td><td class="num">{{ rp($nl['aset']['harga']) }}</td></tr>
                    <tr class="sub"><td>Akumulasi penyusutan inventaris</td><td class="num">({{ rp($n['aset']['akumulasi']) }})</td><td class="num">({{ rp($nl['aset']['akumulasi']) }})</td></tr>
                @endif
                <tr class="total"><td>Jumlah Aktiva</td><td class="num">{{ rp($n['total_aktiva']) }}</td><td class="num">{{ rp($nl['total_aktiva']) }}</td></tr>
                <tr><td colspan="3"><strong>KEWAJIBAN</strong></td></tr>
                <tr class="sub"><td>Simpanan Sukarela</td><td class="num">{{ rp($n['simpanan']['sukarela']) }}</td><td class="num">{{ rp($nl['simpanan']['sukarela']) }}</td></tr>
                <tr><td colspan="3"><strong>EKUITAS</strong></td></tr>
                <tr class="sub"><td>Simpanan Pokok</td><td class="num">{{ rp($n['simpanan']['pokok']) }}</td><td class="num">{{ rp($nl['simpanan']['pokok']) }}</td></tr>
                <tr class="sub"><td>Simpanan Wajib</td><td class="num">{{ rp($n['simpanan']['wajib']) }}</td><td class="num">{{ rp($nl['simpanan']['wajib']) }}</td></tr>
                <tr class="sub"><td>Modal Hibah / Donasi{{ ($n['aset']['hibah'] || $nl['aset']['hibah']) ? ' (termasuk inventaris hibah & aset awal)' : '' }}</td><td class="num">{{ rp($n['modal_hibah']) }}</td><td class="num">{{ rp($nl['modal_hibah']) }}</td></tr>
                <tr class="sub"><td>Cadangan &amp; SHU Tahun Lalu yang Tidak Dibagikan</td><td class="num">{{ rp($n['akumulasi']) }}</td><td class="num">{{ rp($nl['akumulasi']) }}</td></tr>
                @if ($n['lain_lain'] || $nl['lain_lain'])<tr class="sub"><td>Penerimaan/Pengeluaran Lain-lain (bersih)</td><td class="num">{{ rp($n['lain_lain']) }}</td><td class="num">{{ rp($nl['lain_lain']) }}</td></tr>@endif
                <tr class="sub"><td>SHU Tahun Berjalan</td><td class="num">{{ rp($n['shu_berjalan']) }}</td><td class="num">{{ rp($nl['shu_berjalan']) }}</td></tr>
                <tr class="total"><td>Jumlah Kewajiban &amp; Ekuitas</td><td class="num">{{ rp($n['total_pasiva']) }}</td><td class="num">{{ rp($nl['total_pasiva']) }}</td></tr>
            </tbody>
        </table>
        @if ($n['total_aktiva'] !== $n['total_pasiva'])<div class="alert error" style="margin-top:10px">Neraca tidak seimbang. Periksa data transaksi.</div>@endif
    </div>

    <div class="card">
        <h2><span class="no">IV.</span> Perhitungan Hasil Usaha</h2>
        <table>
            <thead><tr><th>Uraian</th><th class="num">{{ $tahun }}</th><th class="num">{{ $tahun - 1 }}</th></tr></thead>
            <tbody>
                <tr><td colspan="3"><strong>PENDAPATAN</strong></td></tr>
                <tr class="sub"><td>Jasa (bunga) pinjaman</td><td class="num">{{ rp($hu['bunga']) }}</td><td class="num">{{ rp($hl['bunga']) }}</td></tr>
                <tr class="sub"><td>Biaya administrasi pinjaman</td><td class="num">{{ rp($hu['admin']) }}</td><td class="num">{{ rp($hl['admin']) }}</td></tr>
                <tr class="sub"><td>Denda keterlambatan</td><td class="num">{{ rp($hu['denda']) }}</td><td class="num">{{ rp($hl['denda']) }}</td></tr>
                <tr class="sub"><td>Pendapatan lain-lain</td><td class="num">{{ rp($hu['pendapatan_lain']) }}</td><td class="num">{{ rp($hl['pendapatan_lain']) }}</td></tr>
                @if ($hu['laba_aset'] || $hl['laba_aset'])<tr class="sub"><td>Laba pelepasan inventaris</td><td class="num">{{ rp($hu['laba_aset']) }}</td><td class="num">{{ rp($hl['laba_aset']) }}</td></tr>@endif
                <tr class="total"><td>Jumlah Pendapatan</td><td class="num">{{ rp($hu['pendapatan']) }}</td><td class="num">{{ rp($hl['pendapatan']) }}</td></tr>
                <tr><td colspan="3"><strong>BIAYA</strong></td></tr>
                <tr class="sub"><td>Biaya operasional</td><td class="num">{{ rp($hu['biaya_operasional']) }}</td><td class="num">{{ rp($hl['biaya_operasional']) }}</td></tr>
                @if ($hu['penyusutan'] || $hl['penyusutan'])<tr class="sub"><td>Biaya penyusutan inventaris</td><td class="num">{{ rp($hu['penyusutan']) }}</td><td class="num">{{ rp($hl['penyusutan']) }}</td></tr>@endif
                @if ($hu['rugi_aset'] || $hl['rugi_aset'])<tr class="sub"><td>Rugi pelepasan inventaris</td><td class="num">{{ rp($hu['rugi_aset']) }}</td><td class="num">{{ rp($hl['rugi_aset']) }}</td></tr>@endif
                <tr class="total"><td>Jumlah Biaya</td><td class="num">{{ rp($hu['biaya']) }}</td><td class="num">{{ rp($hl['biaya']) }}</td></tr>
                <tr class="total"><td>SISA HASIL USAHA (SHU)</td><td class="num">{{ rp($hu['shu']) }}</td><td class="num">{{ rp($hl['shu']) }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="card break">
        <h2><span class="no">V.</span> Arus Kas Tahun {{ $tahun }}</h2>
        <table><tbody>
            <tr class="total"><td>Saldo kas 1 Januari {{ $tahun }}</td><td class="num">{{ rp($arus_kas['saldo_awal']) }}</td></tr>
            <tr><td colspan="2"><strong>Kas masuk</strong></td></tr>
            @foreach (\App\Models\Saving::JENIS as $k => $v)<tr class="sub"><td>Setoran {{ $v }}</td><td class="num">{{ rp($arus_kas['setor'][$k]) }}</td></tr>@endforeach
            <tr class="sub"><td>Angsuran pokok pinjaman</td><td class="num">{{ rp($arus_kas['angsuran_pokok']) }}</td></tr>
            <tr class="sub"><td>Bunga, administrasi &amp; denda</td><td class="num">{{ rp($arus_kas['angsuran_bunga'] + $arus_kas['admin'] + $arus_kas['denda']) }}</td></tr>
            @foreach ($arus_kas['kas_lain'] as $k => $v)@if ((\App\Models\CashEntry::KATEGORI[$k][0] ?? '') === 'masuk')<tr class="sub"><td>{{ \App\Models\CashEntry::KATEGORI[$k][1] }}</td><td class="num">{{ rp($v) }}</td></tr>@endif @endforeach
            @if ($arus_kas['aset']['penjualan'])<tr class="sub"><td>Penjualan inventaris</td><td class="num">{{ rp($arus_kas['aset']['penjualan']) }}</td></tr>@endif
            <tr><td>Jumlah kas masuk</td><td class="num">{{ rp($arus_kas['masuk']) }}</td></tr>
            <tr><td colspan="2"><strong>Kas keluar</strong></td></tr>
            @foreach (\App\Models\Saving::JENIS as $k => $v)<tr class="sub"><td>Penarikan {{ $v }}</td><td class="num">{{ rp($arus_kas['tarik'][$k]) }}</td></tr>@endforeach
            <tr class="sub"><td>Pencairan pinjaman</td><td class="num">{{ rp($arus_kas['pencairan']) }}</td></tr>
            @foreach ($arus_kas['kas_lain'] as $k => $v)@if ((\App\Models\CashEntry::KATEGORI[$k][0] ?? '') === 'keluar')<tr class="sub"><td>{{ \App\Models\CashEntry::KATEGORI[$k][1] }}</td><td class="num">{{ rp($v) }}</td></tr>@endif @endforeach
            @if ($arus_kas['aset']['pembelian'])<tr class="sub"><td>Pembelian inventaris</td><td class="num">{{ rp($arus_kas['aset']['pembelian']) }}</td></tr>@endif
            <tr><td>Jumlah kas keluar</td><td class="num">{{ rp($arus_kas['keluar']) }}</td></tr>
            <tr class="total"><td>Saldo kas 31 Desember {{ $tahun }}</td><td class="num">{{ rp($arus_kas['saldo_akhir']) }}</td></tr>
        </tbody></table>
    </div>

    <div class="card">
        <h2><span class="no">VI.</span> Perkembangan Simpanan</h2>
        <div class="table-wrap"><table>
            <thead><tr><th>Jenis</th><th class="num">Saldo 1 Jan</th><th class="num">Setoran</th><th class="num">Penarikan</th><th class="num">Saldo 31 Des</th></tr></thead>
            <tbody>@foreach ($simpanan as $s)
                <tr><td>{{ $s['label'] }}</td><td class="num">{{ rp($s['awal']) }}</td><td class="num">{{ rp($s['setor']) }}</td><td class="num">{{ rp($s['tarik']) }}</td><td class="num">{{ rp($s['akhir']) }}</td></tr>
            @endforeach</tbody>
            <tfoot><tr><td>Jumlah</td>@foreach (['awal', 'setor', 'tarik', 'akhir'] as $k)<td class="num">{{ rp(collect($simpanan)->sum($k)) }}</td>@endforeach</tr></tfoot>
        </table></div>
    </div>

    <div class="card break">
        <h2><span class="no">VII.</span> Kegiatan Pinjaman</h2>
        <div class="grid g2">
            <table><tbody>
                <tr><td>Pinjaman beredar 1 Januari</td><td class="num">{{ rp($pinjaman['beredar_awal']) }}</td></tr>
                <tr><td>Pinjaman dicairkan ({{ $pinjaman['cair_jumlah'] }} pinjaman, {{ $pinjaman['peminjam'] }} anggota)</td><td class="num">{{ rp($pinjaman['cair_nilai']) }}</td></tr>
                <tr><td>Angsuran pokok diterima</td><td class="num">{{ rp($pinjaman['angsuran_pokok']) }}</td></tr>
                <tr class="total"><td>Pinjaman beredar 31 Desember</td><td class="num">{{ rp($pinjaman['beredar_akhir']) }}</td></tr>
            </tbody></table>
            <table><tbody>
                <tr><td>Jasa (bunga) pinjaman diterima</td><td class="num">{{ rp($pinjaman['angsuran_bunga']) }}</td></tr>
                <tr><td>Pinjaman lunas tahun ini</td><td class="num">{{ $pinjaman['lunas'] }}</td></tr>
                <tr><td>Pengajuan ditolak</td><td class="num">{{ $pinjaman['ditolak'] }}</td></tr>
                <tr><td>Pinjaman masih berjalan 31 Desember</td><td class="num">{{ $pinjaman['aktif_akhir'] }}</td></tr>
            </tbody></table>
        </div>
        <h3 style="margin-top:16px">Kolektibilitas Pinjaman per 31 Desember {{ $tahun }}</h3>
        @php($totalSisa = max(1, collect($kolektibilitas)->sum('sisa')))
        <div class="table-wrap"><table>
            <thead><tr><th>Kualitas</th><th>Kriteria</th><th class="num">Jumlah pinjaman</th><th class="num">Sisa pokok</th><th class="num">Porsi</th></tr></thead>
            <tbody>@foreach ($kolektibilitas as $k => $row)
                <tr><td><span class="badge {{ $k === 'lancar' ? 'ok' : ($k === 'kurang' ? 'warn' : 'bad') }}">{{ $row['label'] }}</span></td><td>{{ $row['ket'] }}</td><td class="num">{{ $row['jumlah'] }}</td><td class="num">{{ rp($row['sisa']) }}</td><td class="num">{{ number_format($row['sisa'] / $totalSisa * 100, 1, ',', '.') }}%</td></tr>
            @endforeach</tbody>
        </table></div>
    </div>

    <div class="card">
        <h2><span class="no">VIII.</span> Rekapitulasi Bulanan</h2>
        <div class="table-wrap"><table>
            <thead><tr><th>Bulan</th><th class="num">Setoran</th><th class="num">Penarikan</th><th class="num">Pencairan</th><th class="num">Angsuran</th><th class="num">Pendapatan</th><th class="num">Biaya</th></tr></thead>
            <tbody>@foreach ($bulanan as $b)
                <tr><td>{{ tgl($b['bulan'], 'F') }}</td>@foreach (['setor', 'tarik', 'cair', 'angsuran', 'pendapatan', 'biaya'] as $k)<td class="num">{{ rp($b[$k], false) }}</td>@endforeach</tr>
            @endforeach</tbody>
            <tfoot><tr><td>Jumlah</td>@foreach (['setor', 'tarik', 'cair', 'angsuran', 'pendapatan', 'biaya'] as $k)<td class="num">{{ rp(collect($bulanan)->sum($k), false) }}</td>@endforeach</tr></tfoot>
        </table></div>
    </div>

    <div class="card break">
        <h2><span class="no">IX.</span> {{ $shu['period'] ? 'Pembagian' : 'Usulan Pembagian' }} SHU Tahun {{ $tahun }}</h2>
        @if ($hu['shu'] <= 0)
            <div class="alert warn">SHU tahun {{ $tahun }} tidak positif ({{ rp($hu['shu']) }}), sehingga tidak ada SHU yang dibagikan.</div>
        @else
            <table>
                <thead><tr><th>Alokasi</th><th class="num">Persen</th><th class="num">Jumlah</th></tr></thead>
                <tbody>@foreach ($shu['rows'] as $r)<tr><td>{{ $r['label'] }}</td><td class="num">{{ rtrim(rtrim(number_format($r['persen'], 2, ',', '.'), '0'), ',') }}%</td><td class="num">{{ rp($r['nilai']) }}</td></tr>@endforeach</tbody>
                <tfoot><tr><td>Jumlah</td><td class="num">{{ rtrim(rtrim(number_format(collect($shu['rows'])->sum('persen'), 2, ',', '.'), '0'), ',') }}%</td><td class="num">{{ rp(collect($shu['rows'])->sum('nilai')) }}</td></tr></tfoot>
            </table>
            <p class="muted" style="margin-top:10px">
                @if ($shu['period'])
                    Perhitungan SHU per anggota sudah dibuat ({{ $shu['period']->status === 'final' ? 'final' : 'draft' }}) untuk {{ $shu['penerima'] }} anggota.
                    <a class="no-print" href="{{ route('admin.shu.show', $shu['period']) }}">Lihat rincian per anggota →</a>
                @else
                    Persentase mengikuti Pengaturan dan diusulkan untuk disahkan dalam RAT. Rincian per anggota dibuat di menu SHU setelah disetujui.
                @endif
            </p>
        @endif
    </div>

    <div class="card">
        <h2><span class="no">X.</span> Pengesahan</h2>
        <p>Demikian laporan pertanggungjawaban pengurus {{ setting('nama_koperasi') }} untuk tahun buku {{ $tahun }}, disampaikan dalam Rapat Anggota Tahunan.</p>
        <p style="text-align:right;margin:18px 0 0">.............................., ............................. {{ $tahun + 1 }}</p>
        <div class="ttd-grid">
            <div>{{ setting('jabatan_ttd') ?: 'Ketua' }}<div class="space">@if ($ttd = ttd_url())<img src="{{ $ttd }}" alt="">@endif</div><div class="nama">{{ setting('nama_ketua') ?: "\u{00A0}" }}</div></div>
            <div>Bendahara<div class="space"></div><div class="nama">{{ $bendahara ?: "\u{00A0}" }}</div></div>
            <div>Mengetahui, Pengawas<div class="space"></div><div class="nama">&nbsp;</div></div>
        </div>
    </div>
</div>
@endsection
