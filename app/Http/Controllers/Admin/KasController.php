<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\KasAccount;
use App\Models\KasTransfer;
use App\Services\FinanceService;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KasController extends Controller
{
    public function index(FinanceService $finance)
    {
        KasAccount::tunaiId();
        $today = today()->toDateString();

        return view('admin.kas.index', [
            'saldo' => $finance->saldoAkun($today),
            'ringkas' => $finance->saldoTunaiBank($today),
            'akun' => KasAccount::orderByRaw("CASE WHEN jenis = 'tunai' THEN 0 ELSE 1 END")->orderBy('urutan')->orderBy('id')->get(),
            'mutasi' => KasTransfer::with(['dari', 'ke', 'petugas'])->latest('tanggal')->latest('id')->limit(30)->get(),
        ]);
    }

    public function buku(Request $request, KasAccount $kasAccount, FinanceService $finance)
    {
        $bulan = $request->query('bulan', today()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = today()->format('Y-m');
        }
        $awal = CarbonImmutable::parse($bulan.'-01');

        return view('admin.kas.buku', [
            'akun' => $kasAccount,
            'bulan' => $bulan,
            'awal' => $awal,
            'buku' => $finance->bukuKas($kasAccount, $awal->toDateString(), $awal->endOfMonth()->toDateString()),
        ]);
    }

    public function transfer(Request $request, FinanceService $finance)
    {
        $request->merge(['jumlah' => Rupiah::parse($request->input('jumlah'))]);
        $data = $request->validate([
            'dari_id' => ['required', 'integer', Rule::exists('kas_accounts', 'id')->where('aktif', true)],
            'ke_id' => ['required', 'integer', 'different:dari_id', Rule::exists('kas_accounts', 'id')->where('aktif', true)],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], ['ke_id.different' => 'Akun asal dan tujuan harus berbeda.'], ['dari_id' => 'akun asal', 'ke_id' => 'akun tujuan']);

        $saldo = $finance->mutasiPerAkun(null, $data['tanggal'])[$data['dari_id']] ?? 0;
        if ($data['jumlah'] > $saldo) {
            return back()->withInput()->withErrors(['jumlah' => 'Saldo akun asal per '.tgl($data['tanggal']).' hanya '.Rupiah::format($saldo).'.']);
        }
        $t = KasTransfer::create($data + ['created_by' => $request->user()->id]);
        ActivityLog::catat('kas.pindah', 'Pindah buku '.Rupiah::format($t->jumlah).' dari '.$t->dari->label().' ke '.$t->ke->label());

        return back()->with('success', 'Pindah buku tercatat.');
    }

    public function destroyTransfer(KasTransfer $kasTransfer)
    {
        ActivityLog::catat('kas.pindah.hapus', 'Hapus pindah buku '.Rupiah::format($kasTransfer->jumlah).' tgl '.tgl($kasTransfer->tanggal));
        $kasTransfer->delete();

        return back()->with('success', 'Pindah buku dihapus.');
    }

    public function storeAkun(Request $request)
    {
        $data = $this->validatedAkun($request);
        $a = KasAccount::create($data + ['jenis' => 'bank', 'aktif' => true, 'urutan' => (int) KasAccount::max('urutan') + 1]);
        ActivityLog::catat('kas.akun', 'Tambah akun kas '.$a->label());

        return back()->with('success', 'Rekening ditambahkan.');
    }

    public function updateAkun(Request $request, KasAccount $kasAccount, FinanceService $finance)
    {
        $data = $this->validatedAkun($request, $kasAccount);
        $data['aktif'] = $request->boolean('aktif');
        if ($kasAccount->jenis === 'tunai') {
            $data['aktif'] = true;
            $data['tampil_transfer'] = false;
        } elseif (! $data['aktif'] && ($finance->mutasiPerAkun(null, today()->toDateString())[$kasAccount->id] ?? 0) !== 0) {
            return back()->with('error', 'Rekening masih bersaldo. Pindahkan saldonya dulu sebelum dinonaktifkan.');
        }
        $kasAccount->update($data);
        ActivityLog::catat('kas.akun', 'Ubah akun kas '.$kasAccount->label());

        return back()->with('success', 'Akun disimpan.');
    }

    private function validatedAkun(Request $request, ?KasAccount $a = null): array
    {
        $tunai = $a?->jenis === 'tunai';
        $data = $request->validate([
            'nama' => [$tunai ? 'required' : 'nullable', 'string', 'max:80'],
            'bank' => [$tunai ? 'nullable' : 'required', 'string', 'max:40'],
            'nomor' => [$tunai ? 'nullable' : 'required', 'string', 'max:30', 'regex:/^[0-9\-\s.]+$/'],
            'atas_nama' => ['nullable', 'string', 'max:80'],
        ], [], ['bank' => 'nama bank / e-wallet', 'nomor' => 'nomor rekening', 'atas_nama' => 'atas nama']);
        if (! $tunai) {
            $data['nama'] = trim($data['bank'].' '.$data['nomor']);
            $data['tampil_transfer'] = $request->boolean('tampil_transfer');
        }

        return $data;
    }
}
