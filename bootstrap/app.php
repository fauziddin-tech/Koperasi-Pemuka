<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\RedirectIfNotInstalled;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Di luar grup "web" (tanpa sesi/cookie) agar tetap jalan walau APP_KEY belum ada.
            \Illuminate\Support\Facades\Route::post('/_deploy', \App\Http\Controllers\DeployController::class);
            \Illuminate\Support\Facades\Route::post('/_cron/pengingat', [\App\Http\Controllers\CronController::class, 'pengingat'])->middleware('throttle:10,1');
            \Illuminate\Support\Facades\Route::post('/_cron/backup', [\App\Http\Controllers\CronController::class, 'backup'])->middleware('throttle:10,1');
            \Illuminate\Support\Facades\Route::post('/_cron/backup/unduh', [\App\Http\Controllers\CronController::class, 'unduhBackup'])->middleware('throttle:10,1');
            \Illuminate\Support\Facades\Route::get('/install', [\App\Http\Controllers\InstallController::class, 'show']);
            \Illuminate\Support\Facades\Route::post('/install', [\App\Http\Controllers\InstallController::class, 'store']);
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureRole::class, 'active' => \App\Http\Middleware\EnsureActive::class]);
        $middleware->prepend(RedirectIfNotInstalled::class);
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
        // Hanya percayai header X-Forwarded-* dari proxy lokal/jaringan privat (mis. reverse proxy di server yang sama).
        // JANGAN pakai '*': pengunjung bisa memalsukan IP lewat X-Forwarded-For dan lolos dari batas percobaan login.
        // Bila kelak memakai Cloudflare, tambahkan rentang IP Cloudflare di sini.
        $middleware->trustProxies(at: ['127.0.0.1', '::1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', 'fc00::/7']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
