<?php

namespace App\Support;

class Installer
{
    public static function lockPath(): string
    {
        return storage_path('app/installed');
    }

    public static function installed(): bool
    {
        return app()->environment('testing') || is_file(self::lockPath());
    }

    public static function markInstalled(): void
    {
        @mkdir(dirname(self::lockPath()), 0755, true);
        file_put_contents(self::lockPath(), 'Terinstal pada '.date('c')."\n");
    }

    /**
     * Tulis file .env berdasarkan .env.example, mengganti nilai pada kunci yang diberikan.
     *
     * @param  array<string, string>  $values
     */
    public static function writeEnv(array $values): void
    {
        $envPath = base_path('.env');
        $template = is_file($envPath) ? file_get_contents($envPath) : file_get_contents(base_path('.env.example'));
        foreach ($values as $key => $value) {
            $line = $key.'='.self::quote($value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
            $template = preg_match($pattern, $template)
                ? preg_replace_callback($pattern, fn () => $line, $template)
                : rtrim($template)."\n".$line."\n";
        }
        file_put_contents($envPath, $template, LOCK_EX);
        @chmod($envPath, 0600);
    }

    private static function quote(string $value): string
    {
        if ($value === '' || preg_match('/^[A-Za-z0-9_.:\/@+=-]+$/', $value)) {
            return $value;
        }

        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
    }
}
