<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'aktif');
        $kategori = $request->query('kategori');
        $q = trim((string) $request->query('q'));
        $assets = Asset::query()
            ->when($status !== 'semua', fn ($w) => $w->where('status', $status))
            ->when($kategori, fn ($w) => $w->where('kategori', $kategori))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama', 'like', "%{$q}%")->orWhere('kode', 'like', "%{$q}%")->orWhere('lokasi', 'like', "%{$q}%")))
            ->orderBy('kode')->get();
        $today = today()->toDateString();

        return view('admin.assets.index', [
            'assets' => $assets, 'status' => $status, 'kategori' => $kategori, 'q' => $q, 'today' => $today,
            'cetak' => $request->boolean('cetak'),
        ]);
    }

    public function create()
    {
        return view('admin.assets.form', ['asset' => new Asset([
            'kode' => Asset::kodeBerikutnya(), 'tanggal_perolehan' => today(), 'jumlah' => 1, 'satuan' => 'unit',
            'kategori' => 'peralatan', 'sumber' => 'beli', 'kondisi' => 'baik', 'umur_bulan' => 48,
        ])]);
    }

    public function store(Request $request)
    {
        $asset = Asset::create($this->validated($request) + ['status' => 'aktif', 'created_by' => $request->user()->id]);
        ActivityLog::catat('inventaris.tambah', "Inventaris {$asset->kode} {$asset->nama} ".Rupiah::format($asset->harga_perolehan));

        return redirect()->route('admin.assets.show', $asset)->with('success', 'Inventaris dicatat.');
    }

    public function show(Asset $asset)
    {
        // Jadwal penyusutan per tahun
        $jadwal = [];
        if ($asset->disusutkan()) {
            $mulai = (int) $asset->tanggal_perolehan->format('Y');
            $akhirSusut = CarbonImmutable::parse($asset->tanggal_perolehan)->addMonths($asset->umur_bulan);
            $sampai = (int) min($akhirSusut->format('Y'), $asset->tanggal_dilepas ? (int) $asset->tanggal_dilepas->format('Y') : PHP_INT_MAX);
            for ($y = $mulai; $y <= $sampai; $y++) {
                $jadwal[] = [
                    'tahun' => $y,
                    'penyusutan' => $asset->penyusutanAntara("{$y}-01-01", "{$y}-12-31"),
                    'akumulasi' => $asset->akumulasiPada("{$y}-12-31"),
                    'nilai_buku' => $asset->nilaiBukuPada("{$y}-12-31"),
                ];
            }
        }

        return view('admin.assets.show', ['asset' => $asset, 'jadwal' => $jadwal, 'today' => today()->toDateString()]);
    }

    public function edit(Asset $asset)
    {
        return view('admin.assets.form', ['asset' => $asset]);
    }

    public function update(Request $request, Asset $asset)
    {
        $asset->update($this->validated($request, $asset));
        ActivityLog::catat('inventaris.ubah', "Inventaris {$asset->kode} diubah");

        return redirect()->route('admin.assets.show', $asset)->with('success', 'Data inventaris disimpan.');
    }

    /** Lepas aset: dijual, rusak, hilang, atau dihibahkan. */
    public function dispose(Request $request, Asset $asset)
    {
        if ($asset->status !== 'aktif') {
            return back()->with('error', 'Inventaris ini sudah dilepas.');
        }
        $request->merge(['nilai_jual' => Rupiah::parse($request->input('nilai_jual'))]);
        $data = $request->validate([
            'tanggal_dilepas' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$asset->tanggal_perolehan->toDateString()],
            'cara_dilepas' => ['required', Rule::in(array_keys(Asset::CARA_DILEPAS))],
            'nilai_jual' => ['nullable', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'kas_jual_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('kas_accounts', 'id')->where('aktif', true)],
        ], [], ['tanggal_dilepas' => 'tanggal dilepas', 'cara_dilepas' => 'cara pelepasan', 'nilai_jual' => 'nilai jual']);
        if ($data['cara_dilepas'] !== 'dijual') {
            $data['nilai_jual'] = 0;
        }
        $ket = trim(($asset->keterangan ? $asset->keterangan."\n" : '').'Dilepas ('.Asset::CARA_DILEPAS[$data['cara_dilepas']].') '.tgl($data['tanggal_dilepas']).(! empty($data['catatan']) ? ': '.$data['catatan'] : ''));
        $asset->update([
            'status' => 'dilepas', 'tanggal_dilepas' => $data['tanggal_dilepas'], 'cara_dilepas' => $data['cara_dilepas'],
            'nilai_jual' => $data['nilai_jual'] ?? 0, 'keterangan' => $ket,
            'kas_jual_id' => $data['cara_dilepas'] === 'dijual' ? ($data['kas_jual_id'] ?? \App\Models\KasAccount::tunaiId()) : null,
        ]);
        $laba = $asset->fresh()->labaPelepasan();
        ActivityLog::catat('inventaris.lepas', "Inventaris {$asset->kode} dilepas ({$data['cara_dilepas']}), ".($laba >= 0 ? 'laba ' : 'rugi ').Rupiah::format(abs($laba)));

        return back()->with('success', 'Inventaris dilepas. '.($laba >= 0 ? 'Laba' : 'Rugi').' pelepasan '.Rupiah::format(abs($laba)).' tercatat di hasil usaha.');
    }

    public function destroy(Asset $asset)
    {
        ActivityLog::catat('inventaris.hapus', "Hapus inventaris {$asset->kode} {$asset->nama} ".Rupiah::format($asset->harga_perolehan));
        $asset->delete();

        return redirect()->route('admin.assets.index')->with('success', 'Data inventaris dihapus.');
    }

    private function validated(Request $request, ?Asset $asset = null): array
    {
        foreach (['harga_perolehan', 'nilai_residu'] as $k) {
            $request->merge([$k => Rupiah::parse($request->input($k))]);
        }
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-\/.]+$/', Rule::unique('assets')->ignore($asset)],
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(array_keys(Asset::KATEGORI))],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'satuan' => ['required', 'string', 'max:20'],
            'tanggal_perolehan' => ['required', 'date', 'before_or_equal:today'],
            'harga_perolehan' => ['required', 'integer', 'min:0', 'max:100000000000'],
            'sumber' => ['required', Rule::in(array_keys(Asset::SUMBER))],
            'umur_tahun' => ['required', 'numeric', 'min:0', 'max:50'],
            'nilai_residu' => ['nullable', 'integer', 'min:0', 'lte:harga_perolehan'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'kondisi' => ['required', Rule::in(array_keys(Asset::KONDISI))],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'kas_beli_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('kas_accounts', 'id')->where('aktif', true)],
        ], ['nilai_residu.lte' => 'Nilai residu tidak boleh melebihi harga perolehan.'], [
            'tanggal_perolehan' => 'tanggal perolehan', 'harga_perolehan' => 'harga perolehan', 'umur_tahun' => 'umur ekonomis', 'nilai_residu' => 'nilai residu',
        ]);
        $data['umur_bulan'] = $data['kategori'] === 'tanah' ? 0 : (int) round($data['umur_tahun'] * 12);
        $data['nilai_residu'] = $data['nilai_residu'] ?? 0;
        $data['kas_beli_id'] = $data['sumber'] === 'beli' ? ($data['kas_beli_id'] ?? \App\Models\KasAccount::tunaiId()) : null;
        unset($data['umur_tahun']);

        return $data;
    }
}
