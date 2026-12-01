<?php

namespace App\Services;

use App\Models\CashEntry;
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

        $masuk = array_sum($setor) + $angsPokok + $angsBunga + $denda + $admin + $kasMasukLain;
        $keluar = array_sum($tarik) + $pencairan + $kasKeluarLain;

        return [
            'setor' => $setor,
            'tarik' => $tarik,
            'pencairan' => $pencairan,
            'admin' => $admin,
            'angsuran_pokok' => $angsPokok,
            'angsuran_bunga' => $angsBunga,
            'denda' => $denda,
            'kas_lain' => $kasLain,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'netto' => $masuk - $keluar,
            // Pendapatan & biaya untuk perhitungan SHU
            'pendapatan' => $angsBunga + $denda + $admin + ($kasLain['pendapatan_lain'] ?? 0),
            'biaya' => $kasLain['biaya_operasional'] ?? 0,
        ];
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
}
