<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Endpoint pasca-deploy untuk hosting tanpa Terminal (upload via FTP).
 * Dipanggil oleh GitHub Actions setelah upload selesai:
 *   POST /_deploy  dengan header  X-Deploy-Token: <DEPLOY_TOKEN>
 * Menjalankan: buat APP_KEY (jika kosong), migrasi database, buat admin pertama, cache.
 */
class DeployController extends Controller
{
    public function __invoke(Request $request)
    {
        if (! \App\Support\Installer::installed()) {
            return response("BELUM DIINSTAL: file sudah ter-upload. Buka /install di browser untuk mengisi database & akun admin.\n", 200)
                ->header('Content-Type', 'text/plain');
        }

        $expected = (string) config('app.deploy_token');
        $given = (string) $request->header('X-Deploy-Token');
        if (strlen($expected) < 32 || ! hash_equals($expected, $given)) {
            return response("Token deploy salah atau DEPLOY_TOKEN di .env belum diisi (min. 32 karakter).\n", 403)
                ->header('Content-Type', 'text/plain');
        }

        @set_time_limit(300);
        $out = [];
        $run = function (string $cmd, array $args = []) use (&$out) {
            $code = Artisan::call($cmd, $args);
            $out[] = "$ php artisan {$cmd}\n".trim(Artisan::output());
            if ($code !== 0) {
                throw new \RuntimeException("Perintah {$cmd} gagal (kode {$code}).");
            }
        };

        try {
            $run('optimize:clear');
            $run('migrate', ['--force' => true]);
            $run('koperasi:install');
            $run('optimize');
            $status = 200;
            $out[] = 'DEPLOY SELESAI';
        } catch (Throwable $e) {
            Log::error('Deploy gagal: '.$e->getMessage());
            $out[] = 'DEPLOY GAGAL: '.$e->getMessage();
            $status = 500;
        }

        return response(implode("\n\n", $out)."\n", $status)->header('Content-Type', 'text/plain');
    }
}
