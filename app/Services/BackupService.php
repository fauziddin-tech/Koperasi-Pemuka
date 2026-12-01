<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Cadangan database dalam PHP murni (shared hosting sering melarang mysqldump/exec).
 * Hasil: file .sql.gz di storage/app/private/backups, bisa dipulihkan lewat phpMyAdmin (Impor).
 */
class BackupService
{
    /** Jumlah file cadangan yang disimpan di server; yang lebih lama dihapus otomatis. */
    public const SIMPAN = 14;

    /** Tabel yang hanya disalin strukturnya (isinya sementara / berisi sesi login). */
    private const TANPA_ISI = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    public static function folder(): string
    {
        return storage_path('app/private/backups');
    }

    /** Nama file aman (dipakai untuk validasi unduhan). */
    public static function namaValid(string $nama): bool
    {
        return (bool) preg_match('/^backup-\d{8}-\d{6}(-[a-z]+)?\.sql\.gz$/', $nama);
    }

    /** Buat cadangan baru; mengembalikan info file. */
    public function buat(string $label = 'harian'): array
    {
        @set_time_limit(300);
        $dir = self::folder();
        if (! is_dir($dir) && ! @mkdir($dir, 0750, true)) {
            throw new RuntimeException('Folder cadangan tidak bisa dibuat: '.$dir);
        }
        $nama = 'backup-'.now()->format('Ymd-His').'-'.preg_replace('/[^a-z]/', '', strtolower($label)).'.sql.gz';
        $path = $dir.'/'.$nama;
        $tmp = $path.'.tmp';
        $gz = gzopen($tmp, 'wb6');
        if (! $gz) {
            throw new RuntimeException('Tidak bisa menulis file cadangan.');
        }

        try {
            $driver = DB::connection()->getDriverName();
            $tulis = fn (string $s) => gzwrite($gz, $s);
            $tulis('-- Cadangan '.Setting::get('nama_koperasi').' · '.now()->format('Y-m-d H:i:s')." · driver {$driver}\n");
            $tulis("-- Pulihkan: phpMyAdmin > pilih database > Impor > pilih file ini (.sql.gz).\n\n");
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $tulis("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");
            } else {
                $tulis("PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n\n");
            }

            $jumlahBaris = 0;
            foreach ($this->tabel($driver) as $t) {
                $q = $driver === 'sqlite' ? '"'.$t.'"' : '`'.$t.'`';
                $tulis("DROP TABLE IF EXISTS {$q};\n".$this->strukturTabel($driver, $t).";\n");
                if (! in_array($t, self::TANPA_ISI, true)) {
                    $jumlahBaris += $this->isiTabel($t, $q, $tulis);
                }
                $tulis("\n");
            }
            $tulis($driver === 'sqlite' ? "COMMIT;\n" : "SET FOREIGN_KEY_CHECKS=1;\n");
            $tulis("-- SELESAI ({$jumlahBaris} baris)\n");
        } catch (\Throwable $e) {
            gzclose($gz);
            @unlink($tmp);
            throw $e;
        }
        gzclose($gz);
        rename($tmp, $path);
        @chmod($path, 0640);

        $this->hapusLama();
        Setting::put(['backup_terakhir' => now()->toDateTimeString()]);

        return ['nama' => $nama, 'ukuran' => filesize($path), 'baris' => $jumlahBaris];
    }

    /** @return list<array{nama:string, ukuran:int, waktu:int}> terbaru di atas */
    public function daftar(): array
    {
        $out = [];
        foreach (glob(self::folder().'/backup-*.sql.gz') ?: [] as $f) {
            $out[] = ['nama' => basename($f), 'ukuran' => filesize($f), 'waktu' => filemtime($f)];
        }
        usort($out, fn ($a, $b) => strcmp($b['nama'], $a['nama']));

        return $out;
    }

    public function terbaru(): ?string
    {
        $d = $this->daftar();

        return $d ? self::folder().'/'.$d[0]['nama'] : null;
    }

    private function hapusLama(): void
    {
        foreach (array_slice($this->daftar(), self::SIMPAN) as $f) {
            @unlink(self::folder().'/'.$f['nama']);
        }
    }

    /** @return list<string> */
    private function tabel(string $driver): array
    {
        if ($driver === 'sqlite') {
            return collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"))->pluck('name')->all();
        }

        return collect(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            ->map(fn ($r) => array_values((array) $r)[0])->sort()->values()->all();
    }

    private function strukturTabel(string $driver, string $t): string
    {
        if ($driver === 'sqlite') {
            return (string) DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$t])->sql;
        }
        $r = (array) DB::selectOne('SHOW CREATE TABLE `'.str_replace('`', '', $t).'`');

        return (string) ($r['Create Table'] ?? array_values($r)[1]);
    }

    private function isiTabel(string $t, string $q, callable $tulis): int
    {
        $pdo = DB::connection()->getPdo();
        $n = 0;
        $kolom = null;
        $buffer = [];
        $flush = function () use (&$buffer, &$kolom, $q, $tulis) {
            if ($buffer) {
                $tulis("INSERT INTO {$q} ({$kolom}) VALUES\n".implode(",\n", $buffer).";\n");
                $buffer = [];
            }
        };
        foreach (DB::table($t)->cursor() as $row) {
            $row = (array) $row;
            $kolom ??= implode(', ', array_map(fn ($c) => str_starts_with($q, '`') ? '`'.$c.'`' : '"'.$c.'"', array_keys($row)));
            $buffer[] = '('.implode(', ', array_map(fn ($v) => match (true) {
                $v === null => 'NULL',
                is_int($v), is_float($v) => (string) $v,
                is_bool($v) => $v ? '1' : '0',
                default => $pdo->quote((string) $v),
            }, $row)).')';
            $n++;
            if (count($buffer) >= 200) {
                $flush();
            }
        }
        $flush();

        return $n;
    }
}
