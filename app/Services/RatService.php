<?php

namespace App\Services;

use App\Models\Installment;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Saving;
use App\Models\Setting;
use App\Models\ShuPeriod;
use Carbon\CarbonImmutable;

/**
 * Menyusun data Laporan Pertanggungjawaban Pengurus untuk Rapat Anggota Tahunan (RAT).
 * Semua angka dihitung ulang dari transaksi "per tanggal" (as of), sehingga laporan tahun lalu
 * tetap sama walaupun dibuka belakangan.
 */
class RatService
{
    public function __construct(private FinanceService $finance) {}

    public function build(int $tahun): array
    {
        $awal = CarbonImmutable::create($tahun, 1, 1);
        $akhir = $awal->endOfYear();
        $akhirLalu = $awal->subDay();

        $hasilUsaha = [
            'ini' => $this->hasilUsaha($awal->toDateString(), $akhir->toDateString()),
            'lalu' => $this->hasilUsaha($awal->subYear()->toDateString(), $akhirLalu->toDateString()),
        ];

        return [
            'tahun' => $tahun,
            'awal' => $awal,
            'akhir' => $akhir,
            'anggota' => $this->keanggotaan($awal, $akhir),
            'neraca' => [
                'ini' => $this->neraca($akhir->toDateString(), $hasilUsaha['ini']['shu']),
                'lalu' => $this->neraca($akhirLalu->toDateString(), $hasilUsaha['lalu']['shu']),
            ],
            'hasil_usaha' => $hasilUsaha,
            'arus_kas' => $this->arusKas($awal, $akhir),
            'simpanan' => $this->simpanan($awal, $akhir),
            'pinjaman' => $this->pinjaman($awal, $akhir),
            'kolektibilitas' => $this->kolektibilitas($akhir->toDateString()),
            'bulanan' => $this->bulanan($awal),
            'shu' => $this->rencanaShu($tahun, $hasilUsaha['ini']['shu']),
        ];
    }

    private function keanggotaan(CarbonImmutable $awal, CarbonImmutable $akhir): array
    {
        $aktifPada = fn (string $tgl) => Member::query()->whereDate('tanggal_masuk', '<=', $tgl)
            ->where(fn ($q) => $q->whereNull('tanggal_keluar')->orWhereDate('tanggal_keluar', '>', $tgl));

        $perBlok = $aktifPada($akhir->toDateString())->get(['blok'])
            ->groupBy(fn ($m) => $m->blok ?: '(tanpa blok)')->map->count()->sortKeys()->all();

        return [
            'awal' => $aktifPada($awal->subDay()->toDateString())->count(),
            'masuk' => Member::whereBetween('tanggal_masuk', [$awal->toDateString(), $akhir->toDateString()])->count(),
            'keluar' => Member::whereBetween('tanggal_keluar', [$awal->toDateString(), $akhir->toDateString()])->count(),
            'akhir' => $aktifPada($akhir->toDateString())->count(),
            'per_blok' => $perBlok,
        ];
    }

    /** Neraca sederhana per tanggal. Aktiva = Kas + Piutang; Pasiva = Simpanan + Ekuitas lain. Selalu seimbang. */
    public function neraca(string $tgl, int $shuTahunBerjalan): array
    {
        $kum = $this->finance->rekap(null, $tgl);
        $kas = $kum['netto'];
        $piutang = $this->piutangPada($tgl);
        $aset = $this->finance->asetPada($tgl);

        $simpanan = [];
        foreach (array_keys(Saving::JENIS) as $j) {
            $simpanan[$j] = $kum['setor'][$j] - $kum['tarik'][$j];
        }
        $lain = $kum['kas_lain'];
        $modalHibah = ($lain['modal'] ?? 0) + $aset['hibah'];
        $lainLain = ($lain['lainnya_masuk'] ?? 0) - ($lain['lainnya_keluar'] ?? 0);
        $shuDibagikan = $lain['pembagian_shu'] ?? 0;
        $akumulasi = ($kum['pendapatan'] - $kum['biaya']) - $shuTahunBerjalan - $shuDibagikan;

        $aktiva = $kas + $piutang + $aset['nilai_buku'];
        $kasSplit = $this->finance->saldoTunaiBank($tgl);
        $pasiva = array_sum($simpanan) + $modalHibah + $lainLain + $akumulasi + $shuTahunBerjalan;

        return [
            'kas' => $kas,
            'kas_tunai' => $kasSplit['tunai'],
            'kas_bank' => $kasSplit['bank'],
            'piutang' => $piutang,
            'aset' => $aset,
            'total_aktiva' => $aktiva,
            'simpanan' => $simpanan,
            'modal_hibah' => $modalHibah,
            'lain_lain' => $lainLain,
            'akumulasi' => $akumulasi,
            'shu_berjalan' => $shuTahunBerjalan,
            'total_pasiva' => $pasiva,
        ];
    }

    /** Sisa pokok pinjaman yang belum kembali pada tanggal tertentu. */
    public function piutangPada(string $tgl): int
    {
        return (int) Installment::query()
            ->join('loans', 'loans.id', '=', 'installments.loan_id')
            ->whereIn('loans.status', ['aktif', 'lunas'])
            ->whereDate('loans.tanggal_cair', '<=', $tgl)
            ->where(fn ($q) => $q->whereNull('installments.tanggal_bayar')->orWhereDate('installments.tanggal_bayar', '>', $tgl))
            ->sum('installments.pokok');
    }

    private function hasilUsaha(string $dari, string $sampai): array
    {
        $r = $this->finance->rekap($dari, $sampai);
        $pendapatanLain = $r['kas_lain']['pendapatan_lain'] ?? 0;

        return [
            'penyusutan' => $r['aset']['penyusutan'],
            'laba_aset' => $r['aset']['laba'],
            'rugi_aset' => $r['aset']['rugi'],
            'biaya_operasional' => $r['kas_lain']['biaya_operasional'] ?? 0,
            'bunga' => $r['angsuran_bunga'],
            'admin' => $r['admin'],
            'denda' => $r['denda'],
            'pendapatan_lain' => $pendapatanLain,
            'pendapatan' => $r['pendapatan'],
            'biaya' => $r['biaya'],
            'shu' => $r['pendapatan'] - $r['biaya'],
        ];
    }

    private function arusKas(CarbonImmutable $awal, CarbonImmutable $akhir): array
    {
        $r = $this->finance->rekap($awal->toDateString(), $akhir->toDateString());

        return $r + [
            'saldo_awal' => $this->finance->saldoKas($awal->subDay()->toDateString()),
            'saldo_akhir' => $this->finance->saldoKas($akhir->toDateString()),
        ];
    }

    private function simpanan(CarbonImmutable $awal, CarbonImmutable $akhir): array
    {
        $r = $this->finance->rekap($awal->toDateString(), $akhir->toDateString());
        $kumAwal = $this->finance->rekap(null, $awal->subDay()->toDateString());
        $rows = [];
        foreach (Saving::JENIS as $j => $label) {
            $saldoAwal = $kumAwal['setor'][$j] - $kumAwal['tarik'][$j];
            $rows[$j] = [
                'label' => $label,
                'awal' => $saldoAwal,
                'setor' => $r['setor'][$j],
                'tarik' => $r['tarik'][$j],
                'akhir' => $saldoAwal + $r['setor'][$j] - $r['tarik'][$j],
            ];
        }

        return $rows;
    }

    private function pinjaman(CarbonImmutable $awal, CarbonImmutable $akhir): array
    {
        [$a, $b] = [$awal->toDateString(), $akhir->toDateString()];
        $cair = Loan::whereIn('status', ['aktif', 'lunas'])->whereBetween('tanggal_cair', [$a, $b]);
        $angs = Installment::whereNotNull('tanggal_bayar')->whereBetween('tanggal_bayar', [$a, $b]);

        return [
            'cair_jumlah' => (clone $cair)->count(),
            'cair_nilai' => (int) (clone $cair)->sum('pokok'),
            'peminjam' => (clone $cair)->distinct()->count('member_id'),
            'angsuran_pokok' => (int) (clone $angs)->sum('pokok'),
            'angsuran_bunga' => (int) (clone $angs)->sum('bunga'),
            'lunas' => Loan::where('status', 'lunas')->whereBetween('tanggal_lunas', [$a, $b])->count(),
            'ditolak' => Loan::where('status', 'ditolak')->whereBetween('tanggal_pengajuan', [$a, $b])->count(),
            'beredar_awal' => $this->piutangPada($awal->subDay()->toDateString()),
            'beredar_akhir' => $this->piutangPada($b),
            'aktif_akhir' => Loan::whereIn('status', ['aktif', 'lunas'])->whereDate('tanggal_cair', '<=', $b)
                ->where(fn ($q) => $q->whereNull('tanggal_lunas')->orWhereDate('tanggal_lunas', '>', $b))->count(),
        ];
    }

    /**
     * Kolektibilitas pinjaman per tanggal, berdasarkan keterlambatan angsuran tertua yang belum dibayar:
     * Lancar (tidak menunggak), Kurang Lancar (1–90 hari), Diragukan (91–180 hari), Macet (> 180 hari).
     */
    public function kolektibilitas(string $tgl): array
    {
        $kelas = [
            'lancar' => ['label' => 'Lancar', 'ket' => 'tidak ada tunggakan', 'jumlah' => 0, 'sisa' => 0],
            'kurang' => ['label' => 'Kurang Lancar', 'ket' => 'terlambat 1–90 hari', 'jumlah' => 0, 'sisa' => 0],
            'ragu' => ['label' => 'Diragukan', 'ket' => 'terlambat 91–180 hari', 'jumlah' => 0, 'sisa' => 0],
            'macet' => ['label' => 'Macet', 'ket' => 'terlambat > 180 hari', 'jumlah' => 0, 'sisa' => 0],
        ];
        $tanggal = CarbonImmutable::parse($tgl);
        $loans = Loan::with('installments')->whereIn('status', ['aktif', 'lunas'])->whereDate('tanggal_cair', '<=', $tgl)
            ->where(fn ($q) => $q->whereNull('tanggal_lunas')->orWhereDate('tanggal_lunas', '>', $tgl))->get();

        foreach ($loans as $loan) {
            $belum = $loan->installments->filter(fn ($i) => $i->tanggal_bayar === null || $i->tanggal_bayar->gt($tanggal));
            if ($belum->isEmpty()) {
                continue;
            }
            $tertua = $belum->filter(fn ($i) => $i->jatuh_tempo->lt($tanggal))->sortBy('jatuh_tempo')->first();
            $hari = $tertua ? (int) $tertua->jatuh_tempo->diffInDays($tanggal) : 0;
            $k = $hari === 0 ? 'lancar' : ($hari <= 90 ? 'kurang' : ($hari <= 180 ? 'ragu' : 'macet'));
            $kelas[$k]['jumlah']++;
            $kelas[$k]['sisa'] += (int) $belum->sum('pokok');
        }

        return $kelas;
    }

    private function bulanan(CarbonImmutable $awal): array
    {
        $rows = [];
        for ($m = 0; $m < 12; $m++) {
            $mulai = $awal->addMonths($m);
            $r = $this->finance->rekap($mulai->toDateString(), $mulai->endOfMonth()->toDateString());
            $rows[] = [
                'bulan' => $mulai,
                'setor' => array_sum($r['setor']),
                'tarik' => array_sum($r['tarik']),
                'cair' => $r['pencairan'],
                'angsuran' => $r['angsuran_pokok'] + $r['angsuran_bunga'],
                'pendapatan' => $r['pendapatan'],
                'biaya' => $r['biaya'],
            ];
        }

        return $rows;
    }

    /** Pembagian SHU: pakai perhitungan SHU tahun itu bila sudah ada, jika belum pakai persentase di Pengaturan. */
    private function rencanaShu(int $tahun, int $shu): array
    {
        $period = ShuPeriod::with('allocations')->where('tahun', $tahun)->first();
        $persen = $period
            ? ['jasa_modal' => $period->persen_jasa_modal, 'jasa_usaha' => $period->persen_jasa_usaha, 'cadangan' => $period->persen_cadangan, 'lainnya' => $period->persen_lainnya]
            : ['jasa_modal' => (float) Setting::get('shu_jasa_modal'), 'jasa_usaha' => (float) Setting::get('shu_jasa_usaha'), 'cadangan' => (float) Setting::get('shu_cadangan'), 'lainnya' => (float) Setting::get('shu_lainnya')];
        $dasar = max(0, $shu);
        $label = ['jasa_modal' => 'Jasa Modal (dibagi ke anggota menurut simpanan)', 'jasa_usaha' => 'Jasa Usaha (dibagi ke anggota menurut bunga pinjaman)', 'cadangan' => 'Dana Cadangan', 'lainnya' => 'Dana Pengurus, Sosial, Pendidikan, dll.'];
        $rows = [];
        foreach ($persen as $k => $p) {
            $rows[$k] = ['label' => $label[$k], 'persen' => $p, 'nilai' => (int) floor($dasar * $p / 100)];
        }

        return [
            'period' => $period,
            'rows' => $rows,
            'penerima' => $period ? $period->allocations->where('total', '>', 0)->count() : null,
        ];
    }
}
