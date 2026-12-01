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

if (! function_exists('logo_url')) {
    /** Logo koperasi sebagai data URI (disimpan di tabel settings), atau null jika belum diunggah. */
    function logo_url(): ?string
    {
        $logo = (string) Setting::get('logo');

        return str_starts_with($logo, 'data:image/') ? $logo : null;
    }
}

if (! function_exists('ttd_url')) {
    /** Gambar tanda tangan ketua (data URI), atau null. */
    function ttd_url(): ?string
    {
        $ttd = (string) Setting::get('ttd');

        return str_starts_with($ttd, 'data:image/') ? $ttd : null;
    }
}

if (! function_exists('csp_nonce')) {
    /** Nonce acak per permintaan untuk tag <script> inline (dipakai header Content-Security-Policy). */
    function csp_nonce(): string
    {
        if (! app()->bound('csp.nonce')) {
            app()->instance('csp.nonce', \Illuminate\Support\Str::random(32));
        }

        return app('csp.nonce');
    }
}

if (! function_exists('inisial_koperasi')) {
    /** Monogram pengganti logo, mis. "Koperasi Simpan Pinjam Warga Pemuka" -> "KP" (huruf pertama kata pertama & terakhir). */
    function inisial_koperasi(): string
    {
        $kata = preg_split('/\s+/', trim((string) Setting::get('nama_koperasi'))) ?: [];
        $kata = array_values(array_filter($kata, fn ($k) => preg_match('/^\p{L}/u', $k)));
        if (! $kata) {
            return 'K';
        }

        return mb_strtoupper(mb_substr($kata[0], 0, 1).(count($kata) > 1 ? mb_substr(end($kata), 0, 1) : ''));
    }
}
