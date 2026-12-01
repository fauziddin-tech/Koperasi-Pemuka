<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\PaymentConfirmation;
use App\Services\PaymentService;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use InvalidArgumentException;

/** Sisi anggota: bayar angsuran via transfer & kirim bukti. Plus tampilan berkas bukti (anggota ybs / pengurus). */
class TransferController extends Controller
{
    public function create(Request $request, Loan $loan, PaymentService $svc)
    {
        $member = $request->user()->member;
        abort_unless($member && $loan->member_id === $member->id, 404);
        $loan->load('installments');
        $belum = $loan->installments->whereNull('tanggal_bayar')->values();
        $pilihan = [];
        $total = 0;
        foreach ($belum as $i => $inst) {
            $total += $inst->pokok + $inst->bunga;
            $pilihan[$i + 1] = ['total' => $total, 'sampai' => $inst->angsuran_ke, 'jatuh_tempo' => $inst->jatuh_tempo];
        }

        return view('anggota.transfer', [
            'loan' => $loan,
            'pilihan' => $pilihan,
            'rekening' => PaymentConfirmation::rekeningKoperasi(),
            'menunggu' => PaymentConfirmation::where('loan_id', $loan->id)->where('status', 'menunggu')->first(),
            'member' => $member,
        ]);
    }

    public function store(Request $request, Loan $loan, PaymentService $svc)
    {
        $member = $request->user()->member;
        abort_unless($member && $loan->member_id === $member->id, 404);
        $rekening = collect(PaymentConfirmation::rekeningKoperasi())->map(fn ($r) => PaymentConfirmation::rekeningLabel($r))->all();
        $request->merge(['jumlah_transfer' => Rupiah::parse($request->input('jumlah_transfer'))]);
        $data = $request->validate([
            'jumlah_angsuran' => ['required', 'integer', 'min:1', 'max:'.max(1, $loan->tenor)],
            'rekening_tujuan' => ['required', 'string', \Illuminate\Validation\Rule::in($rekening)],
            'tanggal_transfer' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.today()->subDays(60)->toDateString()],
            'jumlah_transfer' => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'bank_pengirim' => ['required', 'string', 'max:60'],
            'nama_pengirim' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'rekening_tujuan.in' => 'Pilih rekening tujuan dari daftar.',
            'bukti.required' => 'Unggah foto / file bukti transfer.',
            'bukti.mimes' => 'Bukti transfer harus berupa foto (JPG/PNG/WEBP) atau PDF.',
            'bukti.max' => 'Ukuran bukti transfer maksimal 5 MB.',
            'tanggal_transfer.after_or_equal' => 'Tanggal transfer maksimal 60 hari yang lalu.',
        ], [
            'jumlah_angsuran' => 'jumlah angsuran', 'rekening_tujuan' => 'rekening tujuan', 'tanggal_transfer' => 'tanggal transfer',
            'jumlah_transfer' => 'jumlah transfer', 'bank_pengirim' => 'bank pengirim', 'nama_pengirim' => 'nama pengirim',
        ]);

        try {
            $svc->kirimKonfirmasi($member, $loan, $data, $request->file('bukti'));
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('anggota.pinjaman.show', $loan)
            ->with('success', 'Konfirmasi transfer terkirim. Pengurus akan mengecek mutasi rekening; status pembayaran diperbarui setelah diterima.');
    }

    public function bukti(Request $request, PaymentConfirmation $paymentConfirmation)
    {
        $user = $request->user();
        abort_unless($user->isPengurus() || $user->member?->id === $paymentConfirmation->member_id, 403);
        abort_unless(is_file($paymentConfirmation->buktiFullPath()), 404);

        return response()->file($paymentConfirmation->buktiFullPath(), [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline',
        ]);
    }
}
