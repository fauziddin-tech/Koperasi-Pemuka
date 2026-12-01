<?php

use App\Models\Setting;
use App\Support\Rupiah;
use App\Support\WhatsApp;

if (! function_exists('rp')) {
    function rp(int|float|null $nilai, bool $prefix = true): string
    {
        return Rupiah::format($nilai, $prefix);
    }
}

if (! function_exists('tgl')) {
    function tgl($tanggal, string $format = 'd M Y'): string
    {
        return $tanggal ? \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat($format) : '-';
    }
}

if (! function_exists('wa_link')) {
    function wa_link(?string $no, string $pesan): ?string
    {
        return WhatsApp::link($no, $pesan);
    }
}

if (! function_exists('setting')) {
    function setting(string $key): mixed
    {
        return Setting::get($key);
    }
}
