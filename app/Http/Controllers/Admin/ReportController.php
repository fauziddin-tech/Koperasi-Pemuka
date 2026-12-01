<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Installment;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Saving;
use App\Services\FinanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function bulanan(Request $request, FinanceService $finance)
    {
        $bulan = $request->query('bulan', today()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = today()->format('Y-m');
        }
        $awal = CarbonImmutable::parse($bulan.'-01');
        $akhir = $awal->endOfMonth();

        return view('admin.reports.bulanan', [
            'bulan' => $bulan,
            'awal' => $awal,
            'akhir' => $akhir,
            'rekap' => $finance->rekap($awal->toDateString(), $akhir->toDateString()),
            'saldoAwal' => $finance->saldoKas($awal->subDay()->toDateString()),
            'saldoAkhir' => $finance->saldoKas($akhir->toDateString()),
            'akunAwal' => $finance->saldoAkun($awal->subDay()->toDateString()),
            'akunAkhir' => $finance->saldoAkun($akhir->toDateString()),
            'totalSimpanan' => $finance->totalSimpanan($akhir->toDateString()),
            'anggotaAktif' => Member::where('tanggal_masuk', '<=', $akhir->toDateString())
                ->where(fn ($q) => $q->whereNull('tanggal_keluar')->orWhere('tanggal_keluar', '>', $akhir->toDateString()))->count(),
            'pinjamanCair' => Loan::with('member')->whereBetween('tanggal_cair', [$awal->toDateString(), $akhir->toDateString()])->get(),
            'tunggakan' => Installment::with('loan.member')->whereNull('tanggal_bayar')
                ->whereDate('jatuh_tempo', '<=', $akhir->toDateString())
                ->whereHas('loan', fn ($q) => $q->where('status', 'aktif'))->orderBy('jatuh_tempo')->get(),
        ]);
    }

    /** Laporan Pertanggungjawaban Pengurus untuk Rapat Anggota Tahunan. */
    public function rat(Request $request, \App\Services\RatService $rat)
    {
        $tahunIni = (int) today()->format('Y');
        $tahun = (int) $request->query('tahun', today()->month === 12 ? $tahunIni : $tahunIni - 1);
        $tahun = max(2000, min($tahunIni, $tahun));
        $pertama = \App\Models\Member::min('tanggal_masuk');

        return view('admin.reports.rat', $rat->build($tahun) + [
            'tahunPilihan' => range($tahunIni, max(2000, $pertama ? (int) substr($pertama, 0, 4) : $tahunIni)),
        ]);
    }

    public function saldoAnggota()
    {
        return view('admin.reports.saldo', ['rows' => $this->rows()]);
    }

    public function saldoAnggotaCsv()
    {
        $rows = $this->rows();
        $file = 'saldo-anggota-'.today()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['No Anggota', 'Nama', 'Blok', 'No Rumah', 'No HP', 'Status', 'Simpanan Pokok', 'Simpanan Wajib', 'Simpanan Sukarela', 'Total Simpanan', 'Sisa Pokok Pinjaman'], ';');
            foreach ($rows as $r) {
                fputcsv($out, array_map([self::class, 'selCsv'], [
                    $r['member']->no_anggota, $r['member']->nama, $r['member']->blok, $r['member']->no_rumah, $r['member']->no_hp,
                    $r['member']->status, $r['saldo']['pokok'], $r['saldo']['wajib'], $r['saldo']['sukarela'], $r['saldo']['total'], $r['sisa_pinjaman'],
                ]), ';');
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function rows(): array
    {
        $saldo = Saving::query()
            ->selectRaw("member_id, jenis, SUM(CASE WHEN tipe='setor' THEN jumlah ELSE 0 END) - SUM(CASE WHEN tipe='tarik' THEN jumlah ELSE 0 END) AS saldo")
            ->groupBy('member_id', 'jenis')->get()->groupBy('member_id');
        $sisa = Installment::query()->whereNull('tanggal_bayar')
            ->join('loans', 'loans.id', '=', 'installments.loan_id')->where('loans.status', 'aktif')
            ->selectRaw('loans.member_id, SUM(installments.pokok) AS sisa')->groupBy('loans.member_id')->pluck('sisa', 'member_id');

        return Member::orderBy('blok')->orderBy('no_rumah')->orderBy('nama')->get()->map(function ($m) use ($saldo, $sisa) {
            $s = ['pokok' => 0, 'wajib' => 0, 'sukarela' => 0];
            foreach ($saldo[$m->id] ?? [] as $row) {
                $s[$row->jenis] = (int) $row->saldo;
            }
            $s['total'] = array_sum($s);

            return ['member' => $m, 'saldo' => $s, 'sisa_pinjaman' => (int) ($sisa[$m->id] ?? 0)];
        })->all();
    }

    /**
     * Cegah formula injection: teks yang diawali = + - @ (atau tab/CR) dijalankan Excel sebagai rumus.
     * Nama anggota bisa berasal dari formulir pendaftaran publik, jadi diberi awalan petik.
     */
    public static function selCsv(mixed $v): mixed
    {
        return is_string($v) && $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'".$v : $v;
    }
}
