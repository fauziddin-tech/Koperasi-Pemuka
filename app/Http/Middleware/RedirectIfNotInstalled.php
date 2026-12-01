<?php

namespace App\Http\Middleware;

use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Selama aplikasi belum diinstal, semua halaman diarahkan ke /install. */
class RedirectIfNotInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Installer::installed() && ! $request->is('install', '_deploy', '_cron/*', 'up')) {
            return redirect('/install');
        }

        return $next($request);
    }
}
