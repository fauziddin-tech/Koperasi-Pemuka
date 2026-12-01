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
            \Illuminate\Support\Facades\Route::post('/_cron/pengingat', [\App\Http\Controllers\CronController::class, 'pengingat']);
            \Illuminate\Support\Facades\Route::get('/install', [\App\Http\Controllers\InstallController::class, 'show']);
            \Illuminate\Support\Facades\Route::post('/install', [\App\Http\Controllers\InstallController::class, 'store']);
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->prepend(RedirectIfNotInstalled::class);
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
        // cPanel / proxy hosting: percayai header X-Forwarded-* agar HTTPS terdeteksi benar.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
