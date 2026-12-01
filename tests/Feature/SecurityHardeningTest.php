<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ReportController;
use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberAccountService;
use App\Support\LoginGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function anggota(string $hp = '081211112222'): Member
    {
        $m = Member::create(['no_anggota' => Member::nomorBerikutnya(), 'nama' => 'Warga', 'no_hp' => $hp, 'tanggal_masuk' => today(), 'status' => 'aktif']);
        app(MemberAccountService::class)->buatAtauReset($m);

        return $m->fresh('user');
    }

    public function test_x_forwarded_for_palsu_tidak_bisa_melewati_batas_per_ip(): void
    {
        $status = [];
        for ($i = 0; $i < 12; $i++) {
            $status[] = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])->withHeader('X-Forwarded-For', "203.0.113.$i")
                ->post('/login', ['username' => "akun$i", 'password' => 'salah'])->status();
        }
        // Batas route 10/menit tetap berlaku karena IP asli (bukan header palsu) yang dipakai
        $this->assertSame(429, $status[10]);
        $this->assertSame(429, $status[11]);
    }

    public function test_akun_dikunci_24_jam_setelah_15_gagal_dan_dibuka_saat_pin_direset(): void
    {
        $m = $this->anggota();
        $u = $m->user;
        for ($i = 0; $i < LoginGuard::HARIAN; $i++) {
            LoginGuard::gagal($u, $u->username, '198.51.100.'.$i);   // tiap percobaan dari IP berbeda (botnet)
            RateLimiter::clear('login|'.$u->id);                      // lewati jeda 15 menit
        }
        $this->assertSame(1, ActivityLog::where('aksi', 'login.dikunci')->count());

        $pin = app(MemberAccountService::class)->buatAtauReset($m);   // reset oleh pengurus
        $this->post('/login', ['username' => $u->username, 'password' => $pin])->assertRedirect(route('home'));
    }

    public function test_akun_terkunci_harian_menolak_pin_yang_benar(): void
    {
        $m = $this->anggota();
        $pin = app(MemberAccountService::class)->buatAtauReset($m);
        $u = $m->user->fresh();
        for ($i = 0; $i < LoginGuard::HARIAN; $i++) {
            LoginGuard::gagal($u, $u->username, '198.51.100.'.$i);
            RateLimiter::clear('login|'.$u->id);
        }
        $this->post('/login', ['username' => $u->username, 'password' => $pin])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_satu_ip_yang_menebak_banyak_akun_diblokir(): void
    {
        for ($i = 0; $i < LoginGuard::PER_IP; $i++) {
            LoginGuard::gagal(null, "08120000{$i}", '127.0.0.1');
        }
        $m = $this->anggota('081233334444');
        $pin = app(MemberAccountService::class)->buatAtauReset($m);
        $this->post('/login', ['username' => '081233334444', 'password' => $pin])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_sesi_akun_nonaktif_langsung_dikeluarkan(): void
    {
        $m = $this->anggota();
        $this->actingAs($m->user)->get('/password')->assertOk();
        $m->user->update(['is_active' => false]);
        $this->actingAs($m->user->fresh())->get('/password')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_csv_menetralkan_rumus_excel(): void
    {
        $this->assertSame("'=HYPERLINK(\"http://x\")", ReportController::selCsv('=HYPERLINK("http://x")'));
        $this->assertSame("'+62812", ReportController::selCsv('+62812'));
        $this->assertSame("'@SUM(A1)", ReportController::selCsv('@SUM(A1)'));
        $this->assertSame('Budi', ReportController::selCsv('Budi'));
        $this->assertSame(-5000, ReportController::selCsv(-5000));

        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        Member::create(['no_anggota' => 'KP-0009', 'nama' => '=cmd|calc', 'tanggal_masuk' => today(), 'status' => 'aktif']);
        $csv = $this->actingAs($admin)->get(route('admin.reports.saldo.csv'))->streamedContent();
        $this->assertStringContainsString("'=cmd|calc", $csv);
    }
}
