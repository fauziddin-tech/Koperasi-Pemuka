<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Installment;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Setting;
use App\Services\LoanService;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use InvalidArgumentException;

class LoanController extends Controller
{
    public function __construct(private LoanService $service) {}

    public function index(Request $request)
    {
        $status = $request->query('status', 'aktif');
        $loans = Loan::with(['member', 'installments'])
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->latest('tanggal_pengajuan')->latest('id')->paginate(25)->withQueryString();

        return view('admin.loans.index', compact('loans', 'status'));
    }

    public function create(Request $request)
    {
        return view('admin.loans.create', [
            'members' => Member::aktif()->orderBy('nama')->get(),
            'selected' => $request->query('member_id'),
            'bunga' => (float) Setting::get('bunga_pinjaman'),
            'adminPersen' => (float) Setting::get('biaya_admin_persen'),
            'maksTenor' => (int) Setting::get('maks_tenor'),
            'maksPinjaman' => (int) Setting::get('maks_pinjaman'),
        ]);
    }

    public function store(Request $request)
    {
        $pokok = Rupiah::parse($request->input('pokok'));
        $adminKosong = trim((string) $request->input('biaya_admin')) === '';
        $request->merge([
            'pokok' => $pokok,
            'biaya_admin' => $adminKosong
                ? (int) round($pokok * (float) Setting::get('biaya_admin_persen') / 100)
                : Rupiah::parse($request->input('biaya_admin')),
        ]);
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'pokok' => ['required', 'integer', 'min:100000', 'max:'.max(100000, (int) Setting::get('maks_pinjaman'))],
            'bunga_persen' => ['required', 'numeric', 'min:0', 'max:10'],
            'tenor' => ['required', 'integer', 'min:1', 'max:'.(int) Setting::get('maks_tenor')],
            'biaya_admin' => ['nullable', 'integer', 'min:0'],
            'tujuan' => ['nullable', 'string', 'max:255'],
            'tanggal_pengajuan' => ['required', 'date', 'before_or_equal:today'],
            'langsung_cair' => ['nullable', 'boolean'],
            'tanggal_cair' => ['nullable', 'required_if:langsung_cair,1', 'date', 'before_or_equal:today'],
            'kas_account_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('kas_accounts', 'id')->where('aktif', true)],
        ]);
        $member = Member::findOrFail($data['member_id']);
        if ($member->status !== 'aktif') {
            return back()->withInput()->with('error', 'Anggota tidak aktif.');
        }

        $loan = Loan::create([
            'member_id' => $member->id,
            'pokok' => $data['pokok'],
            'bunga_persen' => $data['bunga_persen'],
            'tenor' => $data['tenor'],
            'biaya_admin' => $data['biaya_admin'] ?? 0,
            'tujuan' => $data['tujuan'] ?? null,
            'status' => 'pengajuan',
            'tanggal_pengajuan' => $data['tanggal_pengajuan'],
            'diajukan_oleh' => $request->user()->id,
        ]);
        ActivityLog::catat('pinjaman.ajukan', "Pengajuan pinjaman {$member->nama} ".Rupiah::format($loan->pokok));

        if ($request->boolean('langsung_cair')) {
            $this->service->setujui($loan, $data['tanggal_cair'], $request->user()->id, $data['kas_account_id'] ?? null);
        }

        return redirect()->route('admin.loans.show', $loan)->with('success', 'Pinjaman tersimpan.');
    }

    public function show(Loan $loan)
    {
        $loan->load(['member', 'installments']);
        $aktifLain = Loan::where('member_id', $loan->member_id)->where('status', 'aktif')->where('id', '!=', $loan->id)->with('installments')->get();

        return view('admin.loans.show', [
            'loan' => $loan,
            'aktifLain' => $aktifLain,
            'saldo' => $loan->member->saldoSimpanan(),
            'preview' => $loan->status === 'pengajuan'
                ? $this->service->jadwal($loan->pokok, $loan->bunga_persen, $loan->tenor, today()->toDateString())
                : null,
        ]);
    }

    public function approve(Request $request, Loan $loan)
    {
        $data = $request->validate(['tanggal_cair' => ['required', 'date', 'before_or_equal:today'], 'kas_account_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('kas_accounts', 'id')->where('aktif', true)]]);
        try {
            $this->service->setujui($loan, $data['tanggal_cair'], $request->user()->id, $data['kas_account_id'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pinjaman disetujui dan dicairkan. Jadwal angsuran sudah dibuat.');
    }

    public function reject(Request $request, Loan $loan)
    {
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:500']]);
        try {
            $this->service->tolak($loan, $data['catatan'] ?? null, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan pinjaman ditolak.');
    }

    public function pay(Request $request, Loan $loan)
    {
        $request->merge(['denda' => Rupiah::parse($request->input('denda'))]);
        $data = $request->validate([
            'jumlah_angsuran' => ['required', 'integer', 'min:1', 'max:'.max(1, $loan->tenor)],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'denda' => ['nullable', 'integer', 'min:0'],
            'metode' => ['nullable', 'in:tunai,transfer'],
            'kas_account_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('kas_accounts', 'id')->where('aktif', true)],
        ]);
        try {
            $dibayar = $this->service->bayar($loan, $data['jumlah_angsuran'], $data['tanggal'], $data['denda'] ?? 0, $request->user()->id, $data['metode'] ?? 'tunai', null, $data['kas_account_id'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pembayaran angsuran tercatat.')
            ->with('bukti_angsuran', collect($dibayar)->pluck('id')->all());
    }

    public function cancelPayment(Installment $installment)
    {
        try {
            $this->service->batalBayar($installment);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pembayaran angsuran dibatalkan.');
    }

    /** Daftar tagihan: angsuran terlambat & jatuh tempo bulan ini, dengan tombol pengingat WhatsApp. */
    public function tagihan(Request $request)
    {
        $sampai = $request->query('sampai', today()->endOfMonth()->toDateString());
        $items = Installment::with('loan.member')->whereNull('tanggal_bayar')
            ->whereDate('jatuh_tempo', '<=', $sampai)
            ->whereHas('loan', fn ($q) => $q->where('status', 'aktif'))
            ->orderBy('jatuh_tempo')->get();

        return view('admin.loans.tagihan', compact('items', 'sampai'));
    }
}
