<?php

namespace Tests\Feature;

use App\Support\Installer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeployInstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_deploy_menolak_token_salah(): void
    {
        config(['app.deploy_token' => null]);
        $this->post('/_deploy', [], ['X-Deploy-Token' => 'apa-saja'])->assertForbidden();

        config(['app.deploy_token' => str_repeat('a', 40)]);
        $this->post('/_deploy')->assertForbidden();
        $this->post('/_deploy', [], ['X-Deploy-Token' => str_repeat('b', 40)])->assertForbidden();
    }

    public function test_installer_terkunci_setelah_terinstal(): void
    {
        // Di lingkungan testing aplikasi dianggap sudah terinstal.
        $this->get('/install')->assertRedirect('/login');
        $this->post('/install', ['nama_koperasi' => 'X'])->assertRedirect('/login');
    }

    public function test_tulis_env(): void
    {
        $backup = is_file(base_path('.env')) ? file_get_contents(base_path('.env')) : null;
        try {
            file_put_contents(base_path('.env'), "APP_NAME=Lama\nDB_PASSWORD=\nDB_HOST=localhost\n");
            Installer::writeEnv(['APP_NAME' => 'Koperasi Warga', 'DB_PASSWORD' => 'p@ss"$x', 'DB_HOST' => '127.0.0.1', 'BARU' => 'ya']);
            $env = file_get_contents(base_path('.env'));
            $this->assertStringContainsString('APP_NAME="Koperasi Warga"', $env);
            $this->assertStringContainsString('DB_PASSWORD="p@ss\"\$x"', $env);
            $this->assertStringContainsString('DB_HOST=127.0.0.1', $env);
            $this->assertStringContainsString('BARU=ya', $env);
            $parsed = \Dotenv\Dotenv::parse($env);
            $this->assertSame('p@ss"$x', $parsed['DB_PASSWORD']);
            $this->assertSame('Koperasi Warga', $parsed['APP_NAME']);
        } finally {
            $backup === null ? @unlink(base_path('.env')) : file_put_contents(base_path('.env'), $backup);
        }
    }
}
