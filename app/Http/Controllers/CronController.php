<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\BackupService;
use App\Services\ReminderService;
use App\Support\Installer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pemicu tugas terjadwal lewat HTTP (dipanggil GitHub Actions setiap pagi),
 * untuk hosting tanpa pengaturan cron. Dilindungi DEPLOY_TOKEN.
 *
 * PENTING: repositori GitHub bersifat publik, sehingga log Actions bisa dibaca siapa saja.
 * Respons di sini hanya berisi angka ringkasan, TANPA nama / No. HP anggota.
 */
class CronController extends Controller
{
    private function izin(Request $request): bool
    {
        $expected = (string) config('app.deploy_token');

        return Installer::installed() && strlen($expected) >= 32 && hash_equals($expected, (string) $request->header('X-Deploy-Token'));
    }

    private function teks(string $isi, int $status = 200)
    {
        return response($isi, $status)->header('Content-Type', 'text/plain');
    }

    public function pengingat(Request $request, ReminderService $svc)
    {
        if (! $this->izin($request)) {
            return $this->teks("Ditolak.\n", 403);
        }
        @set_time_limit(300);
        $h = $svc->jalankan();
        Setting::put(['cron_terakhir' => now()->toDateTimeString()]);
        $status = $h['nonaktif'] ? 'Pengingat WA nonaktif.' : 'Pengingat WA dijalankan.';

        return $this->teks("{$status}\nTerkirim: {$h['terkirim']}, gagal: {$h['gagal']}, tanpa no. HP: {$h['tanpa_hp']}\n(Rincian per anggota: menu WhatsApp Otomatis di admin.)\n");
    }

    public function backup(Request $request, BackupService $svc)
    {
        if (! $this->izin($request)) {
            return $this->teks("Ditolak.\n", 403);
        }
        try {
            $b = $svc->buat('harian');
        } catch (Throwable $e) {
            Log::error('Cadangan harian gagal: '.$e->getMessage());

            return $this->teks("CADANGAN GAGAL. Lihat storage/logs di server.\n", 500);
        }
        Setting::put(['cron_terakhir' => now()->toDateTimeString()]);

        return $this->teks("CADANGAN OK: {$b['nama']} (".number_format($b['ukuran'] / 1024, 1)." KB, {$b['baris']} baris)\n");
    }

    /** Unduh cadangan terbaru (untuk salinan di luar server; dienkripsi oleh GitHub Actions sebelum disimpan). */
    public function unduhBackup(Request $request, BackupService $svc)
    {
        if (! $this->izin($request)) {
            return $this->teks("Ditolak.\n", 403);
        }
        $file = $svc->terbaru();
        abort_unless($file && is_file($file), 404);

        return response()->download($file, basename($file), ['Content-Type' => 'application/gzip']);
    }
}
