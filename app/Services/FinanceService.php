<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\CashEntry;
use App\Models\KasAccount;
use App\Models\KasTransfer;
use App\Support\Rupiah;
use App\Models\Installment;
use App\Models\Loan;
use App\Models\Saving;

/**
 * Semua angka keuangan dihitung langsung dari transaksi (bukan disimpan ganda),
 * sehingga saldo kas selalu konsisten dengan data simpanan, pinjaman, dan angsuran.
 */
class FinanceService
{
    /** Rekap arus kas pada rentang tanggal (inklusif). $dari null = sejak awal. */
    public function rekap(?string $dari, string $sampai): array
    {
        $range = function ($q, string $kolom) use ($dari, $sampai) {
            if ($dari) {
                $q->whereDate($kolom, '>=', $dari);
            }

            return $q->whereDate($kolom, '<=', $sampai);
        };

        $setor = [];
        $tarik = [];
        foreach (array_keys(Saving::JENIS) as $jenis) {
            $setor[$jenis] = (int) $range(Saving::query()->where('jenis', $jenis)->where('tipe', 'setor'), 'tanggal')->sum('jumlah');
            $tarik[$jenis] = (int) $range(Saving::query()->where('jenis', $jenis)->where('tipe', 'tarik'), 'tanggal')->sum('jumlah');
        }

        $cair = $range(Loan::query()->whereIn('status', ['aktif', 'lunas']), 'tanggal_cair');
        $pencairan = (int) (clone $cair)->sum('pokok');
        $admin = (int) (clone $cair)->sum('biaya_admin');

        $angs = $range(Installment::query()->whereNotNull('tanggal_bayar'), 'tanggal_bayar');
        $angsPokok = (int) (clone $angs)->sum('pokok');
        $angsBunga = (int) (clone $angs)->sum('bunga');
        $denda = (int) (clone $angs)->sum('denda');

        $kasLain = $range(CashEntry::query(), 'tanggal')->selectRaw('kategori, SUM(jumlah) as total')
            ->groupBy('kategori')->pluck('total', 'kategori')->map(fn ($v) => (int) $v)->all();
        $kasMasukLain = 0;
        $kasKeluarLain = 0;
        foreach ($kasLain as $kat => $total) {
            if ((CashEntry::KATEGORI[$kat][0] ?? 'masuk') === 'masuk') {
                $kasMasukLain += $total;
            } else {
                $kasKeluarLain += $total;
            }
        }

        $aset = $this->rekapAset($dari, $sampai);

        $masuk = array_sum($setor) + $angsPokok + $angsBunga + $denda + $admin + $kasMasukLain + $aset['penjualan'];
        $keluar = array_sum($tarik) + $pencairan + $kasKeluarLain + $aset['pembelian'];

        return [
            'setor' => $setor,
            'tarik' => $tarik,
            'pencairan' => $pencairan,
            'admin' => $admin,
            'angsuran_pokok' => $angsPokok,
            'angsuran_bunga' => $angsBunga,
            'denda' => $denda,
            'kas_lain' => $kasLain,
            'aset' => $aset,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'netto' => $masuk - $keluar,
            // Pendapatan & biaya untuk perhitungan SHU
            'pendapatan' => $angsBunga + $denda + $admin + ($kasLain['pendapatan_lain'] ?? 0) + $aset['laba'],
            'biaya' => ($kasLain['biaya_operasional'] ?? 0) + $aset['penyusutan'] + $aset['rugi'],
        ];
    }

    /**
     * Pengaruh inventaris pada rentang tanggal:
     * pembelian (kas keluar, hanya sumber "beli"), penjualan (kas masuk), penyusutan (biaya),
     * laba/rugi pelepasan (pendapatan/biaya).
     */
    public function rekapAset(?string $dari, string $sampai): array
    {
        $in = fn ($tgl) => $tgl !== null && (! $dari || $tgl >= $dari) && $tgl <= $sampai;
        $r = ['pembelian' => 0, 'penjualan' => 0, 'penyusutan' => 0, 'laba' => 0, 'rugi' => 0];
        foreach (Asset::query()->whereDate('tanggal_perolehan', '<=', $sampai)->get() as $a) {
            if ($a->sumber === 'beli' && $in($a->tanggal_perolehan->toDateString())) {
                $r['pembelian'] += $a->harga_perolehan;
            }
            $r['penyusutan'] += $a->penyusutanAntara($dari, $sampai);
            if ($a->status === 'dilepas' && $in($a->tanggal_dilepas?->toDateString())) {
                $r['penjualan'] += $a->nilai_jual;
                $laba = $a->labaPelepasan();
                $laba >= 0 ? $r['laba'] += $laba : $r['rugi'] += -$laba;
            }
        }

        return $r;
    }

    /** Ringkasan inventaris yang dimiliki pada tanggal tertentu (untuk neraca). */
    public function asetPada(string $tgl): array
    {
        $r = ['harga' => 0, 'akumulasi' => 0, 'nilai_buku' => 0, 'hibah' => 0];
        foreach (Asset::query()->whereDate('tanggal_perolehan', '<=', $tgl)->get() as $a) {
            if (in_array($a->sumber, ['hibah', 'awal'], true)) {
                $r['hibah'] += $a->harga_perolehan; // menambah ekuitas (bukan dari kas)
            }
            if ($a->dimilikiPada($tgl)) {
                $r['harga'] += $a->harga_perolehan;
                $r['akumulasi'] += $a->akumulasiPada($tgl);
            }
        }
        $r['nilai_buku'] = $r['harga'] - $r['akumulasi'];

        return $r;
    }

    public function saldoKas(string $sampai): int
    {
        return $this->rekap(null, $sampai)['netto'];
    }

    /** Total simpanan anggota (kewajiban koperasi ke anggota). */
    public function totalSimpanan(?string $sampai = null): int
    {
        $q = Saving::query()->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai));

        return (int) (clone $q)->where('tipe', 'setor')->sum('jumlah') - (int) (clone $q)->where('tipe', 'tarik')->sum('jumlah');
    }

    /** Total sisa pokok pinjaman yang masih beredar di anggota (piutang). */
    public function piutang(): int
    {
        return (int) Installment::query()->whereNull('tanggal_bayar')
            ->whereHas('loan', fn ($q) => $q->where('status', 'aktif'))->sum('pokok');
    }

    /**
     * Pergerakan kas per akun pada rentang tanggal (inklusif). $dari null = sejak awal (= saldo).
     * Transaksi tanpa akun (data lama) dihitung sebagai Kas Tunai.
     *
     * @return array<int, int> [kas_account_id => jumlah]
     */
    public function mutasiPerAkun(?string $dari, string $sampai): array
    {
        $tunai = KasAccount::tunaiId();
        $acc = [];
        $add = function ($rows) use (&$acc) {
            foreach ($rows as $id => $v) {
                $acc[(int) $id] = ($acc[(int) $id] ?? 0) + (int) $v;
            }
        };
        $range = function ($q, string $kolom) use ($dari, $sampai) {
            if ($dari) {
                $q->whereDate($kolom, '>=', $dari);
            }

            return $q->whereDate($kolom, '<=', $sampai);
        };
        $akun = fn (string $kol = 'kas_account_id') => "COALESCE({$kol}, {$tunai})";

        $add($range(Saving::query(), 'tanggal')->selectRaw($akun().' AS a, SUM(CASE WHEN tipe = \'setor\' THEN jumlah ELSE 0 END) - SUM(CASE WHEN tipe = \'tarik\' THEN jumlah ELSE 0 END) AS v')
            ->groupByRaw($akun())->pluck('v', 'a'));
        $add($range(Loan::query()->whereIn('status', ['aktif', 'lunas']), 'tanggal_cair')->selectRaw($akun().' AS a, SUM(biaya_admin) - SUM(pokok) AS v')
            ->groupByRaw($akun())->pluck('v', 'a'));
        $add($range(Installment::query()->whereNotNull('tanggal_bayar'), 'tanggal_bayar')->selectRaw($akun().' AS a, SUM(pokok + bunga + denda) AS v')
            ->groupByRaw($akun())->pluck('v', 'a'));
        $add($range(CashEntry::query(), 'tanggal')->selectRaw($akun().' AS a, SUM(CASE WHEN tipe = \'masuk\' THEN jumlah ELSE 0 END) - SUM(CASE WHEN tipe = \'keluar\' THEN jumlah ELSE 0 END) AS v')
            ->groupByRaw($akun())->pluck('v', 'a'));
        $add($range(Asset::query()->where('sumber', 'beli'), 'tanggal_perolehan')->selectRaw($akun('kas_beli_id').' AS a, -SUM(harga_perolehan) AS v')
            ->groupByRaw($akun('kas_beli_id'))->pluck('v', 'a'));
        $add($range(Asset::query()->where('status', 'dilepas')->whereNotNull('tanggal_dilepas'), 'tanggal_dilepas')->selectRaw($akun('kas_jual_id').' AS a, SUM(nilai_jual) AS v')
            ->groupByRaw($akun('kas_jual_id'))->pluck('v', 'a'));
        $add($range(KasTransfer::query(), 'tanggal')->selectRaw('dari_id AS a, -SUM(jumlah) AS v')->groupBy('dari_id')->pluck('v', 'a'));
        $add($range(KasTransfer::query(), 'tanggal')->selectRaw('ke_id AS a, SUM(jumlah) AS v')->groupBy('ke_id')->pluck('v', 'a'));

        return $acc;
    }

    /** Saldo semua akun per tanggal: koleksi [akun, saldo], termasuk akun bersaldo 0. */
    public function saldoAkun(string $sampai): array
    {
        $mut = $this->mutasiPerAkun(null, $sampai);
        $rows = [];
        foreach (KasAccount::orderByRaw("CASE WHEN jenis = 'tunai' THEN 0 ELSE 1 END")->orderBy('urutan')->orderBy('id')->get() as $a) {
            $saldo = $mut[$a->id] ?? 0;
            if (! $a->aktif && $saldo === 0) {
                continue;
            }
            $rows[] = ['akun' => $a, 'saldo' => $saldo];
        }

        return $rows;
    }

    /** Ringkas: ['tunai' => .., 'bank' => .., 'total' => ..] */
    public function saldoTunaiBank(string $sampai): array
    {
        $r = ['tunai' => 0, 'bank' => 0];
        foreach ($this->saldoAkun($sampai) as $row) {
            $r[$row['akun']->isBank() ? 'bank' : 'tunai'] += $row['saldo'];
        }
        $r['total'] = $r['tunai'] + $r['bank'];

        return $r;
    }

    /**
     * Buku kas satu akun: semua transaksi yang memengaruhi akun pada rentang tanggal, dengan saldo berjalan.
     *
     * @return array{saldo_awal:int, rows:list<array{tanggal:string, uraian:string, masuk:int, keluar:int, saldo:int}>, saldo_akhir:int}
     */
    public function bukuKas(KasAccount $a, string $dari, string $sampai): array
    {
        $tunai = KasAccount::tunaiId();
        $milik = fn ($q, string $kol = 'kas_account_id') => $a->id === $tunai
            ? $q->where(fn ($w) => $w->where($kol, $a->id)->orWhereNull($kol))
            : $q->where($kol, $a->id);
        $antara = fn ($q, string $kol) => $q->whereDate($kol, '>=', $dari)->whereDate($kol, '<=', $sampai);
        $rows = [];
        $push = function (string $tgl, string $uraian, int $masuk, int $keluar) use (&$rows) {
            if ($masuk || $keluar) {
                $rows[] = ['tanggal' => $tgl, 'uraian' => $uraian, 'masuk' => $masuk, 'keluar' => $keluar];
            }
        };

        foreach ($antara($milik(Saving::with('member')), 'tanggal')->get() as $s) {
            $push($s->tanggal->toDateString(), ($s->tipe === 'setor' ? 'Setoran ' : 'Penarikan ').$s->jenisLabel().' — '.$s->member->nama, $s->tipe === 'setor' ? $s->jumlah : 0, $s->tipe === 'tarik' ? $s->jumlah : 0);
        }
        foreach ($antara($milik(Loan::with('member')->whereIn('status', ['aktif', 'lunas'])), 'tanggal_cair')->get() as $l) {
            $push($l->tanggal_cair->toDateString(), "Pencairan pinjaman {$l->no_pinjaman} — {$l->member->nama}".($l->biaya_admin ? ' (dipotong admin '.Rupiah::format($l->biaya_admin).')' : ''), 0, $l->pokok - $l->biaya_admin);
        }
        foreach ($antara($milik(Installment::with('loan.member')->whereNotNull('tanggal_bayar')), 'tanggal_bayar')->get() as $i) {
            $push($i->tanggal_bayar->toDateString(), "Angsuran ke-{$i->angsuran_ke} {$i->loan->no_pinjaman} — {$i->loan->member->nama}".($i->denda ? ' + denda' : ''), $i->pokok + $i->bunga + $i->denda, 0);
        }
        foreach ($antara($milik(CashEntry::query()), 'tanggal')->get() as $c) {
            $push($c->tanggal->toDateString(), $c->kategoriLabel().': '.$c->keterangan, $c->tipe === 'masuk' ? $c->jumlah : 0, $c->tipe === 'keluar' ? $c->jumlah : 0);
        }
        foreach ($antara($milik(Asset::query()->where('sumber', 'beli'), 'kas_beli_id'), 'tanggal_perolehan')->get() as $as) {
            $push($as->tanggal_perolehan->toDateString(), "Pembelian inventaris {$as->kode} {$as->nama}", 0, $as->harga_perolehan);
        }
        foreach ($antara($milik(Asset::query()->where('status', 'dilepas')->whereNotNull('tanggal_dilepas'), 'kas_jual_id'), 'tanggal_dilepas')->get() as $as) {
            $push($as->tanggal_dilepas->toDateString(), "Penjualan inventaris {$as->kode} {$as->nama}", $as->nilai_jual, 0);
        }
        foreach ($antara(KasTransfer::with(['dari', 'ke'])->where(fn ($q) => $q->where('dari_id', $a->id)->orWhere('ke_id', $a->id)), 'tanggal')->get() as $t) {
            $keluar = $t->dari_id === $a->id;
            $push($t->tanggal->toDateString(), 'Pindah buku '.($keluar ? 'ke '.$t->ke->label() : 'dari '.$t->dari->label()).($t->keterangan ? ': '.$t->keterangan : ''), $keluar ? 0 : $t->jumlah, $keluar ? $t->jumlah : 0);
        }

        usort($rows, fn ($x, $y) => strcmp($x['tanggal'], $y['tanggal']));
        $awal = $this->mutasiPerAkun(null, \Carbon\CarbonImmutable::parse($dari)->subDay()->toDateString())[$a->id] ?? 0;
        $saldo = $awal;
        foreach ($rows as &$r) {
            $saldo += $r['masuk'] - $r['keluar'];
            $r['saldo'] = $saldo;
        }

        return ['saldo_awal' => $awal, 'rows' => $rows, 'saldo_akhir' => $saldo];
    }
}
