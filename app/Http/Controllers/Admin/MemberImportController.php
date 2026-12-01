<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\MemberImportService;
use App\Support\SpreadsheetReader;
use App\Support\XlsxWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class MemberImportController extends Controller
{
    private const SESSION_KEY = 'impor_anggota';

    public function form()
    {
        return view('admin.members.import', [
            'columns' => MemberImportService::COLUMNS,
            'pokok' => (int) Setting::get('simpanan_pokok'),
        ]);
    }

    public function template()
    {
        $cols = MemberImportService::COLUMNS;
        $headers = array_column($cols, 0);
        $contoh = [
            array_column($cols, 1),
            ['', 'Siti Rahmawati', '', 'B', '7', '081298765432', '', '15/03/2026', '100000', '', ''],
        ];
        $path = tempnam(sys_get_temp_dir(), 'tpl');
        try {
            XlsxWriter::write($path, $headers, $contoh, [14, 26, 20, 8, 10, 16, 24, 15, 16, 22, 24]);

            return response()->download($path, 'template-impor-anggota.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend();
        } catch (RuntimeException) {
            // Tanpa ekstensi zip: kirim CSV
            return response()->streamDownload(function () use ($headers, $contoh) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $headers, ';');
                foreach ($contoh as $r) {
                    fputcsv($out, $r, ';');
                }
                fclose($out);
            }, 'template-impor-anggota.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
    }

    public function preview(Request $request, MemberImportService $service)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
        ], ['file.required' => 'Pilih file Excel (.xlsx) atau CSV terlebih dahulu.', 'file.max' => 'Ukuran file maksimal 5 MB.']);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->with('error', 'Format file harus .xlsx atau .csv. File .xls (Excel lama) silakan "Save As" ke .xlsx dulu.');
        }

        try {
            $rows = SpreadsheetReader::read($file->getRealPath(), $ext);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $result = $service->parse($rows);
        if ($result['error']) {
            return back()->with('error', $result['error']);
        }
        if (! $result['items']) {
            return back()->with('error', 'Tidak ada baris data di bawah judul kolom.');
        }

        $token = Str::random(16);
        $request->session()->put(self::SESSION_KEY, [
            'token' => $token,
            'file' => $file->getClientOriginalName(),
            'items' => $result['items'],
            'buat_akun' => $request->boolean('buat_akun'),
            'pokok_default' => $request->boolean('pokok_default'),
        ]);

        return redirect()->route('admin.members.import.preview');
    }

    public function showPreview(Request $request)
    {
        $data = $request->session()->get(self::SESSION_KEY);
        if (! $data) {
            return redirect()->route('admin.members.import');
        }
        $items = collect($data['items']);

        return view('admin.members.import-preview', [
            'data' => $data,
            'items' => $items,
            'valid' => $items->filter(fn ($i) => ! $i['errors'])->count(),
            'invalid' => $items->filter(fn ($i) => (bool) $i['errors'])->count(),
            'pokok' => (int) Setting::get('simpanan_pokok'),
        ]);
    }

    public function store(Request $request, MemberImportService $service)
    {
        $data = $request->session()->get(self::SESSION_KEY);
        if (! $data || ! hash_equals($data['token'], (string) $request->input('token'))) {
            return redirect()->route('admin.members.import')->with('error', 'Sesi impor kedaluwarsa. Silakan upload ulang file.');
        }
        $request->session()->forget(self::SESSION_KEY);

        $hasil = $service->import($data['items'], $data['buat_akun'], $data['pokok_default'], $request->user()->id);
        if (! $hasil) {
            return redirect()->route('admin.members.import')->with('error', 'Tidak ada baris valid yang bisa diimpor.');
        }

        return redirect()->route('admin.members.import.result')
            ->with('success', count($hasil).' anggota berhasil diimpor.')
            ->with('hasil_impor', $hasil);
    }

    public function result(Request $request)
    {
        $hasil = $request->session()->get('hasil_impor');
        if (! $hasil) {
            return redirect()->route('admin.members.index');
        }

        return view('admin.members.import-result', ['hasil' => $hasil]);
    }
}
