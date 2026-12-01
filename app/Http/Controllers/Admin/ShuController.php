<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CashEntry;
use App\Models\Saving;
use App\Models\Setting;
use App\Models\ShuPeriod;
use App\Services\FinanceService;
use App\Services\ShuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class ShuController extends Controller
{
    public function index(FinanceService $finance)
    {
        $tahun = (int) today()->format('Y');

        return view('admin.shu.index', [
            'periods' => ShuPeriod::orderByDesc('tahun')->get(),
            'tahun' => $tahun,
            'estimasi' => $finance->rekap("{$tahun}-01-01", today()->toDateString()),
            'persen' => [
                'jasa_modal' => Setting::get('shu_jasa_modal'),
                'jasa_usaha' => Setting::get('shu_jasa_usaha'),
                'cadangan' => Setting::get('shu_cadangan'),
                'lainnya' => Setting::get('shu_lainnya'),
            ],
        ]);
    }

    public function store(Request $request, ShuService $service)
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:'.today()->format('Y')],
            'jasa_modal' => ['required', 'numeric', 'min:0', 'max:100'],
            'jasa_usaha' => ['required', 'numeric', 'min:0', 'max:100'],
            'cadangan' => ['required', 'numeric', 'min:0', 'max:100'],
            'lainnya' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        try {
            $period = $service->hitung((int) $data['tahun'], [
                'jasa_modal' => (float) $data['jasa_modal'],
                'jasa_usaha' => (float) $data['jasa_usaha'],
                'cadangan' => (float) $data['cadangan'],
                'lainnya' => (float) $data['lainnya'],
            ], $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.shu.show', $period)->with('success', 'SHU dihitung (status draft). Periksa lalu finalkan.');
    }

    public function show(ShuPeriod $shuPeriod)
    {
        $shuPeriod->load(['allocations' => fn ($q) => $q->orderByDesc('total')->with('member')]);

        return view('admin.shu.show', ['period' => $shuPeriod]);
    }

    /** Finalkan SHU: bagikan ke simpanan sukarela anggota, atau catat dibayar tunai. */
    public function finalize(Request $request, ShuPeriod $shuPeriod)
    {
        $data = $request->validate(['metode' => ['required', Rule::in(['sukarela', 'tunai'])], 'kas_account_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('kas_accounts', 'id')->where('aktif', true)]]);
        $kasId = $data['kas_account_id'] ?? \App\Models\KasAccount::tunaiId();
        if ($shuPeriod->status === 'final') {
            return back()->with('error', 'SHU sudah final.');
        }

        DB::transaction(function () use ($shuPeriod, $data, $request, $kasId) {
            $tanggal = today()->toDateString();
            $total = (int) $shuPeriod->allocations()->sum('total');
            if ($total > 0) {
                // Uang SHU keluar dari kas koperasi...
                CashEntry::create([
                    'tipe' => 'keluar', 'kategori' => 'pembagian_shu', 'jumlah' => $total, 'tanggal' => $tanggal,
                    'keterangan' => "Pembagian SHU tahun {$shuPeriod->tahun} (".($data['metode'] === 'sukarela' ? 'ke simpanan sukarela' : 'tunai').')',
                    'created_by' => $request->user()->id, 'kas_account_id' => $kasId,
                ]);
                // ...dan bila metode sukarela, langsung masuk lagi sebagai simpanan sukarela tiap anggota.
                if ($data['metode'] === 'sukarela') {
                    foreach ($shuPeriod->allocations()->where('total', '>', 0)->get() as $a) {
                        Saving::create([
                            'member_id' => $a->member_id, 'jenis' => 'sukarela', 'tipe' => 'setor', 'jumlah' => $a->total,
                            'tanggal' => $tanggal, 'keterangan' => "SHU tahun {$shuPeriod->tahun}", 'created_by' => $request->user()->id, 'kas_account_id' => $kasId,
                        ]);
                    }
                }
            }
            $shuPeriod->update(['status' => 'final']);
            ActivityLog::catat('shu.final', "SHU tahun {$shuPeriod->tahun} difinalkan ({$data['metode']})");
        });

        return back()->with('success', 'SHU difinalkan dan dibagikan.');
    }
}
