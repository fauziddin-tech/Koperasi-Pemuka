<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CashEntry;
use App\Services\FinanceService;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CashController extends Controller
{
    public function index(Request $request, FinanceService $finance)
    {
        $bulan = $request->query('bulan', today()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = today()->format('Y-m');
        }
        $entries = CashEntry::with('petugas')->where('tanggal', 'like', $bulan.'%')->latest('tanggal')->latest('id')->get();

        return view('admin.cash.index', [
            'entries' => $entries,
            'bulan' => $bulan,
            'saldoKas' => $finance->saldoKas(today()->toDateString()),
            'kasRingkas' => $finance->saldoTunaiBank(today()->toDateString()),
            'kategori' => collect(CashEntry::KATEGORI)->reject(fn ($v, $k) => $k === 'pembagian_shu'),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['jumlah' => Rupiah::parse($request->input('jumlah'))]);
        $data = $request->validate([
            'kategori' => ['required', Rule::in(array_keys(CashEntry::KATEGORI))],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['required', 'string', 'max:255'],
            'kas_account_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('kas_accounts', 'id')->where('aktif', true)],
        ]);
        $data['tipe'] = CashEntry::KATEGORI[$data['kategori']][0];
        $data['kas_account_id'] = $data['kas_account_id'] ?? \App\Models\KasAccount::tunaiId();
        $entry = CashEntry::create($data + ['created_by' => $request->user()->id]);
        ActivityLog::catat('kas.'.$entry->tipe, $entry->kategoriLabel().' '.Rupiah::format($entry->jumlah).': '.$entry->keterangan);

        return back()->with('success', 'Transaksi kas tersimpan.');
    }

    public function destroy(CashEntry $cashEntry)
    {
        if ($cashEntry->kategori === 'pembagian_shu') {
            return back()->with('error', 'Transaksi pembagian SHU tidak bisa dihapus dari sini.');
        }
        ActivityLog::catat('kas.hapus', 'Hapus kas '.$cashEntry->kategoriLabel().' '.Rupiah::format($cashEntry->jumlah).': '.$cashEntry->keterangan);
        $cashEntry->delete();

        return back()->with('success', 'Transaksi kas dihapus.');
    }
}
