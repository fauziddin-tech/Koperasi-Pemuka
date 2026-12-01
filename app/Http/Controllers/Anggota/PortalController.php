<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Setting;
use App\Models\ShuAllocation;
use App\Support\Rupiah;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    private function member(Request $request): Member
    {
        $member = $request->user()->member;
        abort_unless($member, 403, 'Akun ini belum terhubung dengan data anggota. Hubungi pengurus.');

        return $member;
    }

    public function dashboard(Request $request)
    {
        $member = $this->member($request);
        $loans = $member->loans()->whereIn('status', ['aktif', 'pengajuan'])->with('installments')->latest()->get();

        return view('anggota.dashboard', [
            'member' => $member,
            'saldo' => $member->saldoSimpanan(),
            'loans' => $loans,
            'terakhir' => $member->savings()->latest('tanggal')->latest('id')->limit(5)->get(),
            'wajibBulanIni' => $member->savings()->where('jenis', 'wajib')->where('tipe', 'setor')->where('periode', today()->format('Y-m'))->exists(),
            'noWa' => Setting::get('no_wa_koperasi'),
        ]);
    }

    public function simpanan(Request $request)
    {
        $member = $this->member($request);

        return view('anggota.simpanan', [
            'member' => $member,
            'saldo' => $member->saldoSimpanan(),
            'savings' => $member->savings()->latest('tanggal')->latest('id')->paginate(30),
        ]);
    }

    public function pinjaman(Request $request)
    {
        $member = $this->member($request);

        return view('anggota.pinjaman', ['loans' => $member->loans()->with('installments')->latest()->get()]);
    }

    public function showPinjaman(Request $request, Loan $loan)
    {
        abort_unless($loan->member_id === $this->member($request)->id, 404);
        $loan->load('installments');

        return view('anggota.pinjaman-show', compact('loan'));
    }

    public function ajukan(Request $request)
    {
        $member = $this->member($request);

        return view('anggota.ajukan', [
            'member' => $member,
            'bunga' => (float) Setting::get('bunga_pinjaman'),
            'adminPersen' => (float) Setting::get('biaya_admin_persen'),
            'maksTenor' => (int) Setting::get('maks_tenor'),
            'maksPinjaman' => (int) Setting::get('maks_pinjaman'),
            'adaPengajuan' => $member->loans()->where('status', 'pengajuan')->exists(),
        ]);
    }

    public function storeAjukan(Request $request)
    {
        $member = $this->member($request);
        if ($member->status !== 'aktif') {
            return back()->with('error', 'Keanggotaan Anda tidak aktif.');
        }
        if ($member->loans()->where('status', 'pengajuan')->exists()) {
            return back()->with('error', 'Anda masih memiliki pengajuan yang menunggu persetujuan.');
        }
        $request->merge(['pokok' => Rupiah::parse($request->input('pokok'))]);
        $data = $request->validate([
            'pokok' => ['required', 'integer', 'min:100000', 'max:'.max(100000, (int) Setting::get('maks_pinjaman'))],
            'tenor' => ['required', 'integer', 'min:1', 'max:'.(int) Setting::get('maks_tenor')],
            'tujuan' => ['required', 'string', 'max:255'],
            'setuju' => ['accepted'],
        ], ['setuju.accepted' => 'Anda harus menyetujui ketentuan pinjaman.']);

        $loan = Loan::create([
            'member_id' => $member->id,
            'pokok' => $data['pokok'],
            'bunga_persen' => (float) Setting::get('bunga_pinjaman'),
            'tenor' => $data['tenor'],
            'biaya_admin' => (int) round($data['pokok'] * (float) Setting::get('biaya_admin_persen') / 100),
            'tujuan' => $data['tujuan'],
            'status' => 'pengajuan',
            'tanggal_pengajuan' => today(),
            'diajukan_oleh' => $request->user()->id,
        ]);
        ActivityLog::catat('pinjaman.ajukan', "Anggota {$member->nama} mengajukan pinjaman ".Rupiah::format($loan->pokok).' via portal');

        return redirect()->route('anggota.pinjaman.show', $loan)->with('success', 'Pengajuan terkirim. Pengurus akan memprosesnya.');
    }

    public function shu(Request $request)
    {
        $member = $this->member($request);
        $rows = ShuAllocation::with('period')->where('member_id', $member->id)
            ->whereHas('period', fn ($q) => $q->where('status', 'final'))->get()->sortByDesc('period.tahun');

        return view('anggota.shu', compact('rows'));
    }
}
