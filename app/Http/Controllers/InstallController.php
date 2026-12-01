<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\Installer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PDO;
use Throwable;

/**
 * Wizard instalasi sekali pakai: isi koneksi database + akun admin lewat browser.
 * Berjalan tanpa sesi/cookie (APP_KEY belum ada), dan otomatis terkunci setelah berhasil.
 */
class InstallController extends Controller
{
    public function show(Request $request)
    {
        if (Installer::installed()) {
            return redirect('/login');
        }

        return $this->form($request, new MessageBag);
    }

    public function store(Request $request)
    {
        if (Installer::installed()) {
            return redirect('/login');
        }

        $v = Validator::make($request->all(), [
            'nama_koperasi' => ['required', 'string', 'max:150'],
            'app_url' => ['required', 'url', 'max:255'],
            'db_host' => ['required', 'string', 'max:255'],
            'db_port' => ['required', 'integer', 'between:1,65535'],
            'db_database' => ['required', 'string', 'max:64'],
            'db_username' => ['required', 'string', 'max:64'],
            'db_password' => ['nullable', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_username' => ['required', 'alpha_dash', 'max:50'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'deploy_token' => ['nullable', 'string', 'min:32', 'max:255'],
        ], [], [
            'nama_koperasi' => 'nama koperasi', 'app_url' => 'alamat website', 'db_host' => 'host database',
            'db_port' => 'port database', 'db_database' => 'nama database', 'db_username' => 'user database',
            'db_password' => 'password database', 'admin_name' => 'nama admin', 'admin_username' => 'username admin',
            'admin_password' => 'password admin', 'deploy_token' => 'token deploy',
        ]);
        if ($v->fails()) {
            return $this->form($request, $v->errors());
        }
        $d = $v->validated();

        // 1. Uji koneksi database
        try {
            new PDO("mysql:host={$d['db_host']};port={$d['db_port']};dbname={$d['db_database']};charset=utf8mb4",
                $d['db_username'], $d['db_password'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]);
        } catch (Throwable $e) {
            return $this->form($request, new MessageBag(['db_host' => 'Tidak bisa terhubung ke database: '.$e->getMessage()]));
        }

        // 2. Pakai koneksi itu untuk proses ini, lalu migrasi & buat admin
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => $d['db_host'],
            'database.connections.mysql.port' => $d['db_port'],
            'database.connections.mysql.database' => $d['db_database'],
            'database.connections.mysql.username' => $d['db_username'],
            'database.connections.mysql.password' => $d['db_password'] ?? '',
            'cache.default' => 'file',
        ]);
        DB::purge('mysql');

        try {
            @set_time_limit(300);
            Artisan::call('migrate', ['--force' => true]);
            if (User::where('role', 'admin')->exists()) {
                return $this->form($request, new MessageBag(['admin_username' => 'Database ini sudah berisi akun admin. Gunakan database kosong, atau hapus tabelnya terlebih dahulu.']));
            }
            DB::transaction(function () use ($d) {
                $admin = User::create([
                    'name' => $d['admin_name'],
                    'username' => strtolower($d['admin_username']),
                    'role' => 'admin',
                    'password' => $d['admin_password'],
                ]);
                Setting::put(['nama_koperasi' => $d['nama_koperasi']]);
                ActivityLog::create(['user_id' => $admin->id, 'aksi' => 'install', 'keterangan' => 'Aplikasi diinstal', 'ip' => request()->ip()]);
            });
        } catch (Throwable $e) {
            return $this->form($request, new MessageBag(['db_database' => 'Gagal menyiapkan tabel: '.$e->getMessage()]));
        }

        // 3. Simpan konfigurasi ke .env dan kunci installer
        $existingKey = (string) config('app.key');
        $env = [
            'APP_NAME' => $d['nama_koperasi'],
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => rtrim($d['app_url'], '/'),
            'APP_KEY' => str_starts_with($existingKey, 'base64:') ? $existingKey : 'base64:'.base64_encode(random_bytes(32)),
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $d['db_host'],
            'DB_PORT' => (string) $d['db_port'],
            'DB_DATABASE' => $d['db_database'],
            'DB_USERNAME' => $d['db_username'],
            'DB_PASSWORD' => $d['db_password'] ?? '',
            'SESSION_SECURE_COOKIE' => str_starts_with($d['app_url'], 'https://') ? 'true' : 'false',
            'ADMIN_PASSWORD' => '',
        ];
        if (! empty($d['deploy_token'])) {
            $env['DEPLOY_TOKEN'] = $d['deploy_token'];
        }
        try {
            Installer::writeEnv($env);
            Installer::markInstalled();
        } catch (Throwable $e) {
            return $this->form($request, new MessageBag(['app_url' => 'Gagal menulis file .env / storage. Pastikan folder aplikasi bisa ditulis: '.$e->getMessage()]));
        }

        return response()->view('install.done', ['username' => strtolower($d['admin_username'])]);
    }

    private function form(Request $request, MessageBag $errors)
    {
        return response()->view('install.form', [
            'old' => $request->except(['db_password', 'admin_password', 'admin_password_confirmation']),
            'defaultUrl' => $request->getSchemeAndHttpHost(),
            'errors' => (new ViewErrorBag)->put('default', $errors),
        ], $errors->isEmpty() ? 200 : 422);
    }
}
