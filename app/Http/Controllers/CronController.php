<?php

namespace App\Http\Controllers;

use App\Services\ReminderService;
use App\Support\Installer;
use Illuminate\Http\Request;

/**
 * Pemicu tugas terjadwal lewat HTTP (dipanggil GitHub Actions setiap pagi),
 * untuk hosting tanpa pengaturan cron. Dilindungi DEPLOY_TOKEN.
 */
class CronController extends Controller
{
    public function pengingat(Request $request, ReminderService $svc)
    {
        $expected = (string) config('app.deploy_token');
        if (! Installer::installed() || strlen($expected) < 32 || ! hash_equals($expected, (string) $request->header('X-Deploy-Token'))) {
            return response("Ditolak.\n", 403)->header('Content-Type', 'text/plain');
        }
        @set_time_limit(300);
        $h = $svc->jalankan();

        return response(implode("\n", $h['detail'])."\nTerkirim: {$h['terkirim']}, gagal: {$h['gagal']}, tanpa no. HP: {$h['tanpa_hp']}\n", 200)
            ->header('Content-Type', 'text/plain');
    }
}
