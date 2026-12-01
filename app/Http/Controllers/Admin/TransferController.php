<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentConfirmation;
use App\Services\PaymentService;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TransferController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'menunggu');
        $items = PaymentConfirmation::with(['member', 'loan'])
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.transfers.index', ['items' => $items, 'status' => $status]);
    }

    public function show(PaymentConfirmation $paymentConfirmation, PaymentService $svc)
    {
        $c = $paymentConfirmation->load(['member', 'loan.installments', 'installments', 'pemroses']);
        $sisa = $c->loan->installments->whereNull('tanggal_bayar')->count();
        $opsi = [];
        for ($n = 1; $n <= $sisa; $n++) {
            $opsi[$n] = $svc->tagihan($c->loan, $n);
        }

        return view('admin.transfers.show', ['c' => $c, 'opsi' => $opsi]);
    }

    public function approve(Request $request, PaymentConfirmation $paymentConfirmation, PaymentService $svc)
    {
        $request->merge(['denda' => Rupiah::parse($request->input('denda'))]);
        $data = $request->validate([
            'jumlah_angsuran' => ['required', 'integer', 'min:1'],
            'denda' => ['nullable', 'integer', 'min:0'],
            'kas_account_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('kas_accounts', 'id')->where('aktif', true)],
        ]);
        try {
            $svc->terima($paymentConfirmation, $data['jumlah_angsuran'], $data['denda'] ?? 0, $request->user()->id, $data['kas_account_id'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.transfers.index')->with('success', 'Transfer diterima dan angsuran tercatat lunas.');
    }

    public function reject(Request $request, PaymentConfirmation $paymentConfirmation, PaymentService $svc)
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:300']], ['alasan.required' => 'Tuliskan alasan penolakan agar anggota tahu yang harus diperbaiki.']);
        try {
            $svc->tolak($paymentConfirmation, $data['alasan'], $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.transfers.index')->with('success', 'Konfirmasi transfer ditolak.');
    }
}
