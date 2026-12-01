<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class BackupSystemTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-rahasia-untuk-tes-minimal-32-karakter';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.deploy_token' => self::TOKEN]);
        $this->bersihkan();
    }

    protected function tearDown(): void
    {
        $this->bersihkan();
        parent::tearDown();
    }

    private function bersihkan(): void
    {
        foreach (glob(BackupService::folder().'/backup-*') ?: [] as $f) {
            @unlink($f);
        }
    }

    private function admin(string $role = 'admin'): User
    {
        return User::create(['name' => ucfirst($role), 'username' => $role, 'role' => $role, 'password' => 'password123']);
    }

    private function isi(string $path): string
    {
        return (string) gzdecode((string) file_get_contents($path));
    }

    public function test_cadangan_bisa_dipulihkan_ke_database_kosong(): void
    {
        Member::create(['no_anggota' => 'KP-0001', 'nama' => "O'Brien \"Kutip\" ; DROP", 'tanggal_masuk' => today(), 'status' => 'aktif', 'alamat' => "baris1\nbaris2"]);
        Member::create(['no_anggota' => 'KP-0002', 'nama' => 'Siti', 'tanggal_masuk' => today(), 'status' => 'aktif']);
        DB::table('sessions')->insert(['id' => 'rahasia-sesi', 'payload' => 'x', 'last_activity' => time()]);

        $b = app(BackupService::class)->buat('uji');
        $sql = $this->isi(BackupService::folder().'/'.$b['nama']);
        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringNotContainsString('rahasia-sesi', $sql);   // isi tabel sesi tidak ikut
        $this->assertStringEndsWith("baris)\n", $sql);

        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->assertStringContainsString('INSERT INTO `members`', $sql);

            return; // pemulihan MySQL diuji terpisah (impor ke database kosong lewat klien mysql)
        }
        // Pulihkan ke database SQLite baru di memori
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec($sql);
        $this->assertSame(2, (int) $pdo->query('select count(*) from members')->fetchColumn());
        $this->assertSame("O'Brien \"Kutip\" ; DROP", $pdo->query("select nama from members where no_anggota = 'KP-0001'")->fetchColumn());
        $this->assertSame("baris1\nbaris2", $pdo->query("select alamat from members where no_anggota = 'KP-0001'")->fetchColumn());
        $this->assertSame(
            DB::table('users')->count(), (int) $pdo->query('select count(*) from users')->fetchColumn()
        );
        $this->assertNotNull(Setting::get('backup_terakhir'));
    }

    public function test_hanya_14_cadangan_terakhir_disimpan(): void
    {
        $dir = BackupService::folder();
        @mkdir($dir, 0750, true);
        for ($i = 1; $i <= 16; $i++) {
            file_put_contents($dir.sprintf('/backup-202601%02d-010000-harian.sql.gz', $i), gzencode('x'));
        }
        app(BackupService::class)->buat('harian');
        $files = app(BackupService::class)->daftar();
        $this->assertCount(BackupService::SIMPAN, $files);
        $this->assertFileDoesNotExist($dir.'/backup-20260101-010000-harian.sql.gz');
    }

    public function test_endpoint_cron_cadangan_dan_unduh_butuh_token(): void
    {
        $this->post('/_cron/backup')->assertForbidden();
        $this->post('/_cron/backup', [], ['X-Deploy-Token' => 'salah'])->assertForbidden();
        $this->post('/_cron/backup/unduh')->assertForbidden();

        $this->post('/_cron/backup', [], ['X-Deploy-Token' => self::TOKEN])->assertOk()->assertSee('CADANGAN OK');
        $res = $this->post('/_cron/backup/unduh', [], ['X-Deploy-Token' => self::TOKEN])->assertOk();
        $this->assertStringContainsString('CREATE TABLE', (string) gzdecode((string) file_get_contents($res->baseResponse->getFile()->getPathname())));
        $this->assertNotNull(Setting::get('cron_terakhir'));
    }

    public function test_log_cron_publik_tidak_memuat_nama_anggota(): void
    {
        Setting::put(['wa_aktif' => 1, 'wa_provider' => 'uji', 'simpanan_wajib' => 50000, 'wa_wajib_aktif' => 1]);
        Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Bambang Rahasia', 'no_hp' => '081234567890', 'tanggal_masuk' => today()->subYear(), 'status' => 'aktif']);
        $this->post('/_cron/pengingat', [], ['X-Deploy-Token' => self::TOKEN])->assertOk()
            ->assertSee('Terkirim')->assertDontSee('Bambang')->assertDontSee('081234567890');
    }

    public function test_halaman_sistem_admin_dan_unduhan_aman(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/sistem')->assertOk()
            ->assertSee('Cadangan database terakhir')->assertSee('Mode debug')->assertSee('Deteksi IP pengunjung')->assertSee('Versi PHP');

        $this->actingAs($admin)->post(route('admin.system.backup'))->assertSessionHas('success');
        $nama = app(BackupService::class)->daftar()[0]['nama'];
        $this->actingAs($admin)->get(route('admin.system.download', $nama))->assertOk()->assertDownload($nama);
        $this->assertTrue(ActivityLog::where('aksi', 'cadangan.unduh')->exists());

        // Nama file aneh / path traversal ditolak
        foreach (['..env', 'backup-1.sql', 'laravel.log', '.env'] as $bad) {
            $this->actingAs($admin)->get('/admin/sistem/cadangan/'.$bad)->assertNotFound();
        }
    }

    public function test_bendahara_dan_anggota_tidak_bisa_akses_cadangan(): void
    {
        $bendahara = $this->admin('bendahara');
        $this->actingAs($bendahara)->get('/admin/sistem')->assertForbidden();
        $this->actingAs($bendahara)->post(route('admin.system.backup'))->assertForbidden();
        $this->actingAs($bendahara)->get('/admin/sistem/cadangan/backup-20260101-010000-harian.sql.gz')->assertForbidden();
    }

    public function test_beranda_admin_mengingatkan_bila_belum_ada_cadangan(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Belum ada cadangan database');
        app(BackupService::class)->buat('harian');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('Belum ada cadangan database');
    }
}
