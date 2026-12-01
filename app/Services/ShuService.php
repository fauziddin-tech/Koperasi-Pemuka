<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Installment;
use App\Models\Member;
use App\Models\ShuPeriod;
use App\Models\Saving;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * SHU (Sisa Hasil Usaha) = pendapatan - biaya dalam satu tahun buku.
 * Bagian anggota dibagi dua:
 *  - Jasa Modal : proporsional terhadap saldo simpanan anggota per 31 Desember.
 *  - Jasa Usaha : proporsional terhadap bunga pinjaman yang dibayar anggota selama tahun itu.
 * Sisanya (cadangan, dana pengurus, sosial, pendidikan, dll.) tidak dibagikan ke anggota.
 */
class ShuService
{
    public function __construct(private FinanceService $finance) {}

    public function hitung(int $tahun, array $persen, int $userId): ShuPeriod
    {
        $total = array_sum($persen);
        if (abs($total - 100) > 0.001) {
            throw new InvalidArgumentException('Total persentase pembagian SHU harus 100%.');
        }
        $existing = ShuPeriod::query()->where('tahun', $tahun)->first();
        if ($existing && $existing->status === 'final') {
            throw new InvalidArgumentException("SHU tahun {$tahun} sudah final dan tidak bisa dihitung ulang.");
        }

        $akhir = "{$tahun}-12-31";
        $rekap = $this->finance->rekap("{$tahun}-01-01", $akhir);
        $shu = $rekap['pendapatan'] - $rekap['biaya'];
        $dibagi = max(0, $shu);
        $totalModal = (int) floor($dibagi * $persen['jasa_modal'] / 100);
        $totalUsaha = (int) floor($dibagi * $persen['jasa_usaha'] / 100);

        // Saldo simpanan tiap anggota per akhir tahun
        $saldo = Saving::query()->whereDate('tanggal', '<=', $akhir)
            ->selectRaw("member_id, SUM(CASE WHEN tipe='setor' THEN jumlah ELSE 0 END) - SUM(CASE WHEN tipe='tarik' THEN jumlah ELSE 0 END) AS saldo")
            ->groupBy('member_id')->pluck('saldo', 'member_id')->map(fn ($v) => max(0, (int) $v));

        // Bunga yang dibayar tiap anggota selama tahun berjalan
        $bunga = Installment::query()->whereNotNull('tanggal_bayar')
            ->whereBetween('tanggal_bayar', ["{$tahun}-01-01", $akhir])
            ->join('loans', 'loans.id', '=', 'installments.loan_id')
            ->selectRaw('loans.member_id, SUM(installments.bunga) AS bunga')
            ->groupBy('loans.member_id')->pluck('bunga', 'member_id')->map(fn ($v) => (int) $v);

        $sumSaldo = $saldo->sum();
        $sumBunga = $bunga->sum();
        $memberIds = $saldo->keys()->merge($bunga->keys())->unique();

        return DB::transaction(function () use ($existing, $tahun, $rekap, $shu, $persen, $totalModal, $totalUsaha, $userId, $memberIds, $saldo, $bunga, $sumSaldo, $sumBunga) {
            $existing?->delete();
            $period = ShuPeriod::create([
                'tahun' => $tahun,
                'pendapatan' => $rekap['pendapatan'],
                'biaya' => $rekap['biaya'],
                'shu_bersih' => $shu,
                'persen_jasa_modal' => $persen['jasa_modal'],
                'persen_jasa_usaha' => $persen['jasa_usaha'],
                'persen_cadangan' => $persen['cadangan'],
                'persen_lainnya' => $persen['lainnya'],
                'total_jasa_modal' => $totalModal,
                'total_jasa_usaha' => $totalUsaha,
                'status' => 'draft',
                'created_by' => $userId,
            ]);

            foreach (Member::query()->whereIn('id', $memberIds)->pluck('id') as $id) {
                $s = (int) ($saldo[$id] ?? 0);
                $b = (int) ($bunga[$id] ?? 0);
                $jm = $sumSaldo > 0 ? (int) floor($totalModal * $s / $sumSaldo) : 0;
                $ju = $sumBunga > 0 ? (int) floor($totalUsaha * $b / $sumBunga) : 0;
                $period->allocations()->create([
                    'member_id' => $id,
                    'saldo_simpanan' => $s,
                    'bunga_dibayar' => $b,
                    'jasa_modal' => $jm,
                    'jasa_usaha' => $ju,
                    'total' => $jm + $ju,
                ]);
            }
            ActivityLog::catat('shu.hitung', "SHU tahun {$tahun} dihitung (SHU bersih {$shu})");

            return $period->load('allocations.member');
        });
    }
}
