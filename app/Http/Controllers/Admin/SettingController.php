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
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:512'],
            'nama_ketua' => ['nullable', 'string', 'max:100'],
            'jabatan_ttd' => ['nullable', 'string', 'max:50'],
            'ttd' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:256'],
            'ttd_gambar' => ['nullable', 'string', 'max:400000'],
            'rekening' => ['nullable', 'array', 'max:3'],
            'rekening.*.bank' => ['nullable', 'string', 'max:40'],
            'rekening.*.nomor' => ['nullable', 'string', 'max:30', 'regex:/^[0-9\-\s.]+$/'],
            'rekening.*.nama' => ['nullable', 'string', 'max:80'],
        ], [
            'logo.mimes' => 'Logo harus berupa gambar PNG, JPG, atau WEBP.', 'logo.max' => 'Ukuran logo maksimal 512 KB.',
            'ttd.mimes' => 'Tanda tangan harus berupa gambar PNG, JPG, atau WEBP.', 'ttd.max' => 'Ukuran gambar tanda tangan maksimal 256 KB.',
        ]);
        $totalShu = $data['shu_jasa_modal'] + $data['shu_jasa_usaha'] + $data['shu_cadangan'] + $data['shu_lainnya'];
        if (abs($totalShu - 100) > 0.001) {
            return back()->withInput()->withErrors(['shu_jasa_modal' => 'Total persentase SHU harus 100% (sekarang '.$totalShu.'%).']);
        }
        $rekening = collect($data['rekening'] ?? [])->map(fn ($r) => ['bank' => trim((string) ($r['bank'] ?? '')), 'nomor' => trim((string) ($r['nomor'] ?? '')), 'nama' => trim((string) ($r['nama'] ?? ''))])
            ->filter(fn ($r) => $r['bank'] !== '' && $r['nomor'] !== '')->values()->all();
        unset($data['logo'], $data['ttd'], $data['ttd_gambar'], $data['rekening']);
        $data['rekening'] = json_encode($rekening);
        $data['nama_ketua'] = $data['nama_ketua'] ?? '';
        $data['jabatan_ttd'] = $data['jabatan_ttd'] ?? '';

        if ($request->hasFile('logo')) {
            if (! $uri = $this->fileToDataUri($request->file('logo'))) {
                return back()->withInput()->withErrors(['logo' => 'File logo bukan gambar yang valid.']);
            }
            $data['logo'] = $uri;
        } elseif ($request->boolean('hapus_logo')) {
            $data['logo'] = '';
        }

        // Tanda tangan: unggahan file, atau goresan dari kanvas (data URI PNG)
        if ($request->hasFile('ttd')) {
            if (! $uri = $this->fileToDataUri($request->file('ttd'))) {
                return back()->withInput()->withErrors(['ttd' => 'File tanda tangan bukan gambar yang valid.']);
            }
            $data['ttd'] = $uri;
        } elseif (filled($request->input('ttd_gambar'))) {
            if (! $uri = $this->canvasToDataUri((string) $request->input('ttd_gambar'))) {
                return back()->withInput()->withErrors(['ttd' => 'Gambar tanda tangan tidak valid. Silakan ulangi.']);
            }
            $data['ttd'] = $uri;
        } elseif ($request->boolean('hapus_ttd')) {
            $data['ttd'] = '';
        }

        Setting::put($data);
        ActivityLog::catat('pengaturan', 'Pengaturan koperasi diubah');

        return back()->with('success', 'Pengaturan disimpan.');
    }

    private function fileToDataUri(\Illuminate\Http\UploadedFile $file): ?string
    {
        $mime = $file->getMimeType();
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true) || @getimagesize($file->getRealPath()) === false) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($file->getRealPath()));
    }

    /** Hanya menerima data URI PNG yang benar-benar gambar PNG valid (maks. 256 KB). */
    private function canvasToDataUri(string $uri): ?string
    {
        if (! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $uri, $m)) {
            return null;
        }
        $bin = base64_decode($m[1], true);
        if ($bin === false || strlen($bin) > 256 * 1024) {
            return null;
        }
        $info = @getimagesizefromstring($bin);
        if ($info === false || $info[2] !== IMAGETYPE_PNG) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($bin);
    }
}
