<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\BackupService;
use App\Services\SystemCheckService;
use Illuminate\Http\Request;
use Throwable;

/** Halaman admin: cadangan database & pemeriksaan kesehatan / keamanan server. */
class SystemController extends Controller
{
    public function index(Request $request, BackupService $backup, SystemCheckService $cek)
    {
        $hasil = $cek->periksa($request);

        return view('admin.system.index', [
            'cek' => collect($hasil)->groupBy('grup'),
            'ringkas' => SystemCheckService::ringkas($hasil),
            'files' => $backup->daftar(),
            'adaKunciGithub' => strlen((string) config('app.deploy_token')) >= 32,
        ]);
    }

    public function backup(BackupService $svc)
    {
        try {
            $b = $svc->buat('manual');
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Cadangan gagal: '.$e->getMessage());
        }
        ActivityLog::catat('cadangan.buat', "Cadangan database manual dibuat ({$b['nama']})");

        return back()->with('success', "Cadangan dibuat: {$b['nama']} (".SystemCheckService::ukuran($b['ukuran']).", {$b['baris']} baris data).");
    }

    public function download(string $nama)
    {
        abort_unless(BackupService::namaValid($nama), 404);
        $path = BackupService::folder().'/'.$nama;
        abort_unless(is_file($path), 404);
        ActivityLog::catat('cadangan.unduh', "Mengunduh cadangan database {$nama}");

        return response()->download($path, $nama, ['Content-Type' => 'application/gzip']);
    }
}
