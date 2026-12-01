<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Installment;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Saving;
use App\Models\Setting;
use App\Services\FinanceService;

class DashboardController extends Controller
{
    public function index(FinanceService $finance)
    {
        $today = today()->toDateString();
        $periode = today()->format('Y-m');
        $bulanIni = $finance->rekap(today()->startOfMonth()->toDateString(), $today);

        $anggotaAktif = Member::aktif()->count();
        $sudahWajib = Saving::query()->where('jenis', 'wajib')->where('tipe', 'setor')->where('periode', $periode)
            ->distinct()->count('member_id');

        return view('admin.dashboard', [
            'saldoKas' => $finance->saldoKas($today),
            'kasRingkas' => $finance->saldoTunaiBank($today),
            'totalSimpanan' => $finance->totalSimpanan(),
            'piutang' => $finance->piutang(),
            'anggotaAktif' => $anggotaAktif,
            'sudahWajib' => $sudahWajib,
            'periode' => $periode,
            'bulanIni' => $bulanIni,
            'pengajuan' => Loan::with('member')->where('status', 'pengajuan')->latest()->get(),
            'terlambat' => Installment::with('loan.member')->whereNull('tanggal_bayar')
                ->whereDate('jatuh_tempo', '<', $today)
                ->whereHas('loan', fn ($q) => $q->where('status', 'aktif'))
                ->orderBy('jatuh_tempo')->limit(10)->get(),
            'jatuhTempo' => Installment::with('loan.member')->whereNull('tanggal_bayar')
                ->whereBetween('jatuh_tempo', [$today, today()->addDays(7)->toDateString()])
                ->whereHas('loan', fn ($q) => $q->where('status', 'aktif'))
                ->orderBy('jatuh_tempo')->get(),
            'wajibBulanan' => (int) Setting::get('simpanan_wajib'),
        ]);
    }
}
