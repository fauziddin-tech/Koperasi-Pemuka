<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Installment;
use App\Models\KasAccount;
use App\Models\Loan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LoanService
{
    /**
     * Jadwal angsuran metode flat: pokok dibagi rata (sisa pembulatan masuk angsuran terakhir),
     * bunga tetap = pokok x bunga% per bulan.
     *
     * @return list<array{angsuran_ke:int, jatuh_tempo:string, pokok:int, bunga:int}>
     */
    public function jadwal(int $pokok, float $bungaPersen, int $tenor, string $tanggalCair): array
    {
        if ($tenor < 1) {
            throw new InvalidArgumentException('Tenor minimal 1 bulan.');
        }
        $pokokBulanan = intdiv($pokok, $tenor);
        $bunga = (int) round($pokok * $bungaPersen / 100);
        $mulai = CarbonImmutable::parse($tanggalCair);
        $rows = [];
        for ($i = 1; $i <= $tenor; $i++) {
            $rows[] = [
                'angsuran_ke' => $i,
                'jatuh_tempo' => $mulai->addMonthsNoOverflow($i)->toDateString(),
                'pokok' => $i === $tenor ? $pokok - $pokokBulanan * ($tenor - 1) : $pokokBulanan,
                'bunga' => $bunga,
            ];
        }

        return $rows;
    }

    public function setujui(Loan $loan, string $tanggalCair, int $prosesOleh, ?int $kasId = null): Loan
    {
        if ($loan->status !== 'pengajuan') {
            throw new InvalidArgumentException('Hanya pengajuan yang bisa disetujui.');
        }

        return DB::transaction(function () use ($loan, $tanggalCair, $prosesOleh, $kasId) {
            $loan->fill([
                'status' => 'aktif',
                'tanggal_cair' => $tanggalCair,
                'diproses_oleh' => $prosesOleh,
                'kas_account_id' => $kasId ?? KasAccount::tunaiId(),
            ]);
            $loan->no_pinjaman = $this->nomorBaru($tanggalCair);
            $loan->save();

            foreach ($this->jadwal($loan->pokok, $loan->bunga_persen, $loan->tenor, $tanggalCair) as $row) {
                $loan->installments()->create($row);
            }
            ActivityLog::catat('pinjaman.setujui', "Pinjaman {$loan->no_pinjaman} a.n. {$loan->member->nama} dicairkan");

            return $loan->fresh(['installments', 'member']);
        });
    }

    public function tolak(Loan $loan, ?string $catatan, int $prosesOleh): void
    {
        if ($loan->status !== 'pengajuan') {
            throw new InvalidArgumentException('Hanya pengajuan yang bisa ditolak.');
        }
        $loan->update(['status' => 'ditolak', 'catatan' => $catatan, 'diproses_oleh' => $prosesOleh]);
        ActivityLog::catat('pinjaman.tolak', "Pengajuan pinjaman #{$loan->id} a.n. {$loan->member->nama} ditolak");
    }

    /**
     * Bayar $jumlahAngsuran angsuran berikutnya (berurutan). Denda dicatat pada angsuran pertama yang dibayar.
     *
     * @return list<Installment>
     */
    public function bayar(Loan $loan, int $jumlahAngsuran, string $tanggal, int $denda, int $penerima, string $metode = 'tunai', ?int $konfirmasiId = null, ?int $kasId = null): array
    {
        if ($kasId) {
            $metode = KasAccount::find($kasId)?->isBank() ? 'transfer' : 'tunai';
        } else {
            $kasId = $metode === 'transfer'
                ? (KasAccount::aktif()->where('jenis', 'bank')->orderBy('urutan')->orderBy('id')->value('id') ?? KasAccount::tunaiId())
                : KasAccount::tunaiId();
        }
        if ($loan->status !== 'aktif') {
            throw new InvalidArgumentException('Pinjaman tidak dalam status berjalan.');
        }

        return DB::transaction(function () use ($loan, $jumlahAngsuran, $tanggal, $denda, $penerima, $metode, $konfirmasiId, $kasId) {
            $belum = $loan->installments()->whereNull('tanggal_bayar')->orderBy('angsuran_ke')
                ->lockForUpdate()->limit($jumlahAngsuran)->get();
            if ($belum->isEmpty()) {
                throw new InvalidArgumentException('Semua angsuran sudah lunas.');
            }
            $dibayar = [];
            foreach ($belum as $idx => $inst) {
                $inst->update([
                    'tanggal_bayar' => $tanggal,
                    'denda' => $idx === 0 ? $denda : 0,
                    'metode' => $metode,
                    'payment_confirmation_id' => $konfirmasiId,
                    'kas_account_id' => $kasId,
                    'diterima_oleh' => $penerima,
                ]);
                $dibayar[] = $inst;
            }
            $this->cekLunas($loan, $tanggal);
            $ke = collect($dibayar)->pluck('angsuran_ke')->implode(', ');
            ActivityLog::catat('angsuran.bayar', "Angsuran ke-{$ke} pinjaman {$loan->no_pinjaman} dibayar");

            return $dibayar;
        });
    }

    public function batalBayar(Installment $inst): void
    {
        DB::transaction(function () use ($inst) {
            $loan = $inst->loan;
            $terakhir = $loan->installments()->whereNotNull('tanggal_bayar')->max('angsuran_ke');
            if ((int) $terakhir !== $inst->angsuran_ke) {
                throw new InvalidArgumentException('Hanya pembayaran angsuran terakhir yang bisa dibatalkan.');
            }
            if ($inst->payment_confirmation_id) {
                throw new InvalidArgumentException('Angsuran ini dibayar lewat konfirmasi transfer yang sudah diterima; tidak bisa dibatalkan dari sini.');
            }
            $inst->update(['tanggal_bayar' => null, 'denda' => 0, 'metode' => null, 'kas_account_id' => null, 'diterima_oleh' => null]);
            if ($loan->status === 'lunas') {
                $loan->update(['status' => 'aktif', 'tanggal_lunas' => null]);
            }
            ActivityLog::catat('angsuran.batal', "Pembayaran angsuran ke-{$inst->angsuran_ke} pinjaman {$loan->no_pinjaman} dibatalkan");
        });
    }

    private function cekLunas(Loan $loan, string $tanggal): void
    {
        if (! $loan->installments()->whereNull('tanggal_bayar')->exists()) {
            $loan->update(['status' => 'lunas', 'tanggal_lunas' => $tanggal]);
        }
    }

    private function nomorBaru(string $tanggal): string
    {
        $prefix = 'PJ-'.CarbonImmutable::parse($tanggal)->format('Ym').'-';
        $last = Loan::query()->where('no_pinjaman', 'like', $prefix.'%')->orderByDesc('no_pinjaman')->value('no_pinjaman');
        $n = $last ? ((int) substr($last, -3)) + 1 : 1;

        return $prefix.str_pad((string) $n, 3, '0', STR_PAD_LEFT);
    }
}
