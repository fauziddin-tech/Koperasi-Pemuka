<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\Installer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Pemeriksaan kesehatan & keamanan server untuk halaman admin "Cadangan & Cek Sistem". */
class SystemCheckService
{
    public const OK = 'ok';

    public const WARN = 'warn';

    public const BAD = 'bad';

    /** @return list<array{grup:string, nama:string, status:string, detail:string}> */
    public function periksa(?Request $request = null): array
    {
        $c = [];
        $add = function (string $grup, string $nama, string $status, string $detail) use (&$c) {
            $c[] = compact('grup', 'nama', 'status', 'detail');
        };

        // ---------- Cadangan & tugas harian ----------
        $backup = Setting::get('backup_terakhir');
        $umurBackup = $backup ? Carbon::parse($backup)->diffInHours(now()) : null;
        $add('Cadangan', 'Cadangan database terakhir',
            $umurBackup === null ? self::BAD : ($umurBackup <= 30 ? self::OK : ($umurBackup <= 72 ? self::WARN : self::BAD)),
            $backup ? Carbon::parse($backup)->translatedFormat('d M Y H:i').' ('.Carbon::parse($backup)->diffForHumans().')' : 'Belum pernah ada cadangan.');
        $jumlah = count(app(BackupService::class)->daftar());
        $add('Cadangan', 'File cadangan di server', $jumlah > 0 ? self::OK : self::WARN, $jumlah.' file (disimpan '.BackupService::SIMPAN.' terakhir)');
        $cron = Setting::get('cron_terakhir');
        $umurCron = $cron ? Carbon::parse($cron)->diffInHours(now()) : null;
        $add('Cadangan', 'Tugas harian otomatis (GitHub Actions)',
            $umurCron !== null && $umurCron <= 30 ? self::OK : self::WARN,
            $cron ? 'Terakhir berjalan '.Carbon::parse($cron)->diffForHumans() : 'Belum pernah berjalan. Pastikan secret DEPLOY_TOKEN ada di GitHub.');

        // ---------- Keamanan konfigurasi ----------
        $add('Keamanan', 'Mode debug (APP_DEBUG)', config('app.debug') ? self::BAD : self::OK,
            config('app.debug') ? 'AKTIF: pesan error menampilkan detail server. Ubah APP_DEBUG=false di .env.' : 'Nonaktif');
        $add('Keamanan', 'Lingkungan (APP_ENV)', app()->environment('production') ? self::OK : self::WARN, (string) config('app.env'));
        $add('Keamanan', 'Kunci aplikasi (APP_KEY)', strlen((string) config('app.key')) >= 40 ? self::OK : self::BAD, config('app.key') ? 'Terisi' : 'KOSONG');
        $https = str_starts_with((string) config('app.url'), 'https://');
        $add('Keamanan', 'HTTPS', $https ? self::OK : self::BAD, (string) config('app.url'));
        $add('Keamanan', 'Cookie sesi hanya lewat HTTPS', config('session.secure') ? self::OK : self::WARN,
            config('session.secure') ? 'Ya' : 'Tidak. Isi SESSION_SECURE_COOKIE=true di .env.');
        $add('Keamanan', 'Sesi terenkripsi', config('session.encrypt') ? self::OK : self::WARN, config('session.encrypt') ? 'Ya' : 'Tidak');
        // Baca langsung dari file .env (env() kosong saat konfigurasi di-cache di server)
        $adminPass = preg_match('/^ADMIN_PASSWORD=(.*)$/m', (string) @file_get_contents(base_path('.env')), $m) ? trim($m[1], " \t\"'") : '';
        $add('Keamanan', 'ADMIN_PASSWORD di .env', $adminPass === '' ? self::OK : self::BAD,
            $adminPass === '' ? 'Kosong (baik)' : 'Masih terisi. Hapus baris ADMIN_PASSWORD dari .env.');
        $token = (string) config('app.deploy_token');
        $add('Keamanan', 'Token deploy (DEPLOY_TOKEN)', strlen($token) >= 32 ? self::OK : self::WARN,
            strlen($token) >= 32 ? 'Terisi ('.strlen($token).' karakter)' : 'Belum diisi / terlalu pendek. Deploy & tugas harian otomatis tidak berjalan.');
        $add('Keamanan', 'Installer terkunci', Installer::installed() ? self::OK : self::BAD, Installer::installed() ? 'Ya' : 'Tidak');
        $envPerm = @fileperms(base_path('.env'));
        $add('Keamanan', 'Izin file .env', $envPerm === false ? self::WARN : (($envPerm & 0o004) ? self::WARN : self::OK),
            $envPerm === false ? 'Tidak terbaca' : substr(sprintf('%o', $envPerm), -4).(($envPerm & 0o004) ? ' (bisa dibaca semua pengguna server; sebaiknya 0600)' : ''));
        $admins = User::where('role', 'admin')->where('is_active', true)->count();
        $add('Keamanan', 'Jumlah admin aktif', $admins >= 1 && $admins <= 3 ? self::OK : self::WARN,
            $admins.' akun'.($admins > 3 ? '. Batasi akses admin; gunakan peran Bendahara untuk petugas.' : ''));
        $dikunci = ActivityLog::where('aksi', 'login.dikunci')->where('created_at', '>=', now()->subDays(7))->count();
        $add('Keamanan', 'Akun terkunci (7 hari)', $dikunci === 0 ? self::OK : self::WARN,
            $dikunci === 0 ? 'Tidak ada' : "{$dikunci} kali. Lihat Log Aktivitas: kemungkinan ada yang mencoba menebak PIN.");

        // ---------- Deteksi IP (untuk pembatas login) ----------
        if ($request) {
            $remote = (string) $request->server('REMOTE_ADDR');
            $ip = (string) $request->ip();
            $xff = (string) $request->header('X-Forwarded-For');
            $privat = ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            $add('Keamanan', 'Deteksi IP pengunjung', $privat ? self::WARN : self::OK,
                "IP Anda menurut aplikasi: {$ip}".($xff !== '' ? " · X-Forwarded-For: {$xff}" : '')." · REMOTE_ADDR: {$remote}"
                .($privat ? '. IP terbaca sebagai alamat internal: semua pengunjung bisa dianggap satu IP. Hubungi pengembang.' : '. Cocokkan dengan IP internet Anda.'));
        }

        // ---------- Server ----------
        $add('Server', 'Versi PHP', version_compare(PHP_VERSION, '8.2.0', '>=') ? self::OK : self::BAD, PHP_VERSION);
        foreach (['pdo_mysql' => 'database', 'mbstring' => 'teks', 'openssl' => 'enkripsi', 'zlib' => 'cadangan .gz', 'fileinfo' => 'unggahan',
            'zip' => 'impor Excel', 'gd' => 'olah foto'] as $ext => $guna) {
            $wajib = in_array($ext, ['pdo_mysql', 'mbstring', 'openssl', 'zlib', 'fileinfo'], true);
            $ada = extension_loaded($ext);
            $add('Server', "Ekstensi PHP {$ext}", $ada ? self::OK : ($wajib ? self::BAD : self::WARN), ($ada ? 'Aktif' : 'Tidak aktif')." ({$guna})");
        }
        try {
            $versi = DB::connection()->getDriverName() === 'sqlite' ? 'SQLite '.DB::selectOne('select sqlite_version() as v')->v : DB::selectOne('select version() as v')->v;
            $add('Server', 'Koneksi database', self::OK, $versi);
        } catch (Throwable $e) {
            $add('Server', 'Koneksi database', self::BAD, $e->getMessage());
        }
        try {
            $migrator = app('migrator');
            $jalan = $migrator->getRepository()->getRan();
            $ada = array_map(fn ($f) => $migrator->getMigrationName($f), array_values($migrator->getMigrationFiles(database_path('migrations'))));
            $belum = array_diff($ada, $jalan);
            $add('Server', 'Migrasi database', $belum ? self::BAD : self::OK, $belum ? count($belum).' belum dijalankan. Jalankan deploy ulang.' : 'Terbaru');
        } catch (Throwable $e) {
            $add('Server', 'Migrasi database', self::WARN, 'Tidak bisa dicek: '.$e->getMessage());
        }
        foreach (['storage/app/private', 'storage/framework/sessions', 'storage/logs', 'bootstrap/cache'] as $dir) {
            $ok = is_dir(base_path($dir)) && is_writable(base_path($dir));
            $add('Server', "Folder {$dir} bisa ditulis", $ok ? self::OK : self::BAD, $ok ? 'Ya' : 'TIDAK. Upload/cadangan/sesi akan gagal.');
        }
        $free = @disk_free_space(storage_path());
        if ($free !== false) {
            $add('Server', 'Ruang disk tersisa', $free > 500 * 1024 * 1024 ? self::OK : ($free > 100 * 1024 * 1024 ? self::WARN : self::BAD), self::ukuran((int) $free));
        }
        $errors = $this->errorLog24Jam();
        $add('Server', 'Error aplikasi (24 jam)', $errors === 0 ? self::OK : ($errors < 10 ? self::WARN : self::BAD),
            $errors === 0 ? 'Tidak ada' : "{$errors} entri error di storage/logs.");
        $add('Server', 'Zona waktu', config('app.timezone') === 'Asia/Jakarta' ? self::OK : self::WARN, config('app.timezone').' · sekarang '.now()->format('d/m/Y H:i'));

        return $c;
    }

    /** @param  list<array{status:string}>  $hasil */
    public static function ringkas(array $hasil): array
    {
        $n = array_count_values(array_column($hasil, 'status'));

        return ['ok' => $n[self::OK] ?? 0, 'warn' => $n[self::WARN] ?? 0, 'bad' => $n[self::BAD] ?? 0];
    }

    public static function ukuran(int $b): string
    {
        foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $u) {
            if ($b < 1024 || $u === 'TB') {
                return ($u === 'B' ? $b : number_format($b, 1, ',', '.')).' '.$u;
            }
            $b /= 1024;
        }

        return '';
    }

    private function errorLog24Jam(): int
    {
        $n = 0;
        $batas = now()->subDay();
        foreach (glob(storage_path('logs/laravel*.log')) ?: [] as $f) {
            if (filemtime($f) < $batas->getTimestamp()) {
                continue;
            }
            $h = @fopen($f, 'r');
            if (! $h) {
                continue;
            }
            // Baca maks. 2 MB terakhir agar cepat
            fseek($h, max(0, filesize($f) - 2 * 1024 * 1024));
            while (($line = fgets($h)) !== false) {
                if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY):/', $line, $m)
                    && Carbon::parse($m[1])->gte($batas)) {
                    $n++;
                }
            }
            fclose($h);
        }

        return $n;
    }
}
