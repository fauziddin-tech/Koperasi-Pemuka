<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

/*
 * Membuat akun admin pertama. Aman dijalankan berkali-kali (tidak membuat ganda).
 * Bisa dipanggil otomatis saat deploy cPanel: nilai diambil dari ADMIN_USERNAME & ADMIN_PASSWORD di .env.
 */
Artisan::command('koperasi:install {--username=} {--password=} {--name=Administrator}', function () {
    if (User::where('role', 'admin')->exists()) {
        \App\Support\Installer::markInstalled();
        $this->info('Admin sudah ada, dilewati.');

        return 0;
    }
    $username = strtolower((string) ($this->option('username') ?: env('ADMIN_USERNAME', 'admin')));
    $password = (string) ($this->option('password') ?: env('ADMIN_PASSWORD', ''));
    if (strlen($password) < 8) {
        $this->warn('Admin BELUM dibuat: isi ADMIN_PASSWORD (min. 8 karakter) di file .env lalu deploy ulang, atau jalankan dengan --password=...');

        return 0;
    }
    User::create(['name' => $this->option('name'), 'username' => $username, 'role' => 'admin', 'password' => $password]);
    \App\Support\Installer::markInstalled();
    $this->info("Admin '{$username}' dibuat. Segera login, lalu HAPUS baris ADMIN_PASSWORD dari .env.");

    return 0;
})->purpose('Buat akun admin pertama koperasi');

Artisan::command('koperasi:pengingat-wa {--dry-run : Hanya tampilkan, tidak mengirim}', function (\App\Services\ReminderService $svc) {
    $h = $svc->jalankan((bool) $this->option('dry-run'));
    foreach ($h['detail'] as $d) {
        $this->line($d);
    }
    $this->info("Terkirim: {$h['terkirim']}, gagal: {$h['gagal']}, tanpa no. HP: {$h['tanpa_hp']}");

    return 0;
})->purpose('Kirim pengingat jatuh tempo angsuran via WhatsApp');

// Untuk hosting yang memakai cron cPanel: "* * * * * php /home/AKUN/koperasi/artisan schedule:run"
\Illuminate\Support\Facades\Schedule::command('koperasi:pengingat-wa')->dailyAt('08:00')->withoutOverlapping();
