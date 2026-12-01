<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Support\Rupiah;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $values = [];
        foreach (Setting::DEFAULTS as $k => $v) {
            $values[$k] = Setting::get($k);
        }

        return view('admin.settings.edit', compact('values'));
    }

    public function update(Request $request)
    {
        foreach (['simpanan_pokok', 'simpanan_wajib', 'maks_pinjaman'] as $k) {
            $request->merge([$k => Rupiah::parse($request->input($k))]);
        }
        $data = $request->validate([
            'nama_koperasi' => ['required', 'string', 'max:150'],
            'alamat_koperasi' => ['nullable', 'string', 'max:255'],
            'no_wa_koperasi' => ['nullable', 'string', 'max:20'],
            'simpanan_pokok' => ['required', 'integer', 'min:0'],
            'simpanan_wajib' => ['required', 'integer', 'min:0'],
            'bunga_pinjaman' => ['required', 'numeric', 'min:0', 'max:10'],
            'biaya_admin_persen' => ['required', 'numeric', 'min:0', 'max:10'],
            'maks_tenor' => ['required', 'integer', 'min:1', 'max:120'],
            'maks_pinjaman' => ['required', 'integer', 'min:100000'],
            'shu_jasa_modal' => ['required', 'numeric', 'min:0', 'max:100'],
            'shu_jasa_usaha' => ['required', 'numeric', 'min:0', 'max:100'],
            'shu_cadangan' => ['required', 'numeric', 'min:0', 'max:100'],
            'shu_lainnya' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        $totalShu = $data['shu_jasa_modal'] + $data['shu_jasa_usaha'] + $data['shu_cadangan'] + $data['shu_lainnya'];
        if (abs($totalShu - 100) > 0.001) {
            return back()->withInput()->withErrors(['shu_jasa_modal' => 'Total persentase SHU harus 100% (sekarang '.$totalShu.'%).']);
        }
        Setting::put($data);
        ActivityLog::catat('pengaturan', 'Pengaturan koperasi diubah');

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
