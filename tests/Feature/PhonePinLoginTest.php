<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use App\Services\MemberAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhonePinLoginTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $no, ?string $hp): Member
    {
        return Member::create(['no_anggota' => $no, 'nama' => 'Warga '.$no, 'no_hp' => $hp, 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif']);
    }

    public function test_akun_baru_pakai_no_hp_dan_pin_6_angka(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $this->actingAs($admin)->post(route('admin.members.store'), [
            'no_anggota' => 'KP-0001', 'nama' => 'Andi', 'no_hp' => '+62 812-3456-7890', 'tanggal_masuk' => today()->toDateString(), 'buat_akun' => 1,
        ])->assertSessionHas('akun_baru');
        $akun = session('akun_baru');
        $this->assertSame('081234567890', $akun['username']);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $akun['password']);
        $this->assertFalse(MemberAccountService::isWeakPin($akun['password']));
        $this->assertStringContainsString('wa.me/6281234567890', $akun['wa']);
        $pin = $akun['password'];
        auth()->logout();

        // No. HP dalam format apa pun
        foreach (['081234567890', '+62 812 3456 7890', '6281234567890', '0812-3456-7890'] as $login) {
            $this->post('/login', ['username' => $login, 'password' => $pin])->assertRedirect(route('home'));
            auth()->logout();
        }
        // No. Anggota tetap bisa sebagai cadangan
        $this->post('/login', ['username' => 'kp-0001', 'password' => $pin])->assertRedirect(route('home'));
        auth()->logout();

        // reset PIN: PIN lama tidak berlaku
        $m = Member::firstWhere('no_anggota', 'KP-0001');
        $this->actingAs($admin)->post(route('admin.members.akun', $m))->assertSessionHas('akun_baru');
        $pinBaru = session('akun_baru')['password'];
        auth()->logout();
        $this->post('/login', ['username' => '081234567890', 'password' => $pin])->assertSessionHasErrors('username');
        $this->post('/login', ['username' => '081234567890', 'password' => $pinBaru])->assertRedirect(route('home'));
    }

    public function test_ganti_no_hp_mengubah_login_dan_no_hp_ganda_pakai_no_anggota(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $svc = app(MemberAccountService::class);
        $a = $this->member('KP-0001', '081111111111');
        $b = $this->member('KP-0002', '081111111111'); // suami-istri satu nomor
        $c = $this->member('KP-0003', null);
        $svc->buatAtauReset($a);
        $svc->buatAtauReset($b);
        $svc->buatAtauReset($c);
        $this->assertSame('081111111111', $a->fresh()->user->username);
        $this->assertSame('kp-0002', $b->fresh()->user->username);
        $this->assertSame('kp-0003', $c->fresh()->user->username);

        $this->actingAs($admin)->put(route('admin.members.update', $b), [
            'no_anggota' => 'KP-0002', 'nama' => $b->nama, 'no_hp' => '0822 2222 2222', 'tanggal_masuk' => '2026-01-01',
        ])->assertSessionHasNoErrors();
        $this->assertSame('082222222222', $b->fresh()->user->username);
    }

    public function test_kunci_akun_setelah_5_kali_salah(): void
    {
        $m = $this->member('KP-0001', '081234567890');
        $u = User::create(['name' => 'A', 'username' => '081234567890', 'role' => 'anggota', 'password' => '482916']);
        $m->update(['user_id' => $u->id]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => '081234567890', 'password' => '000000']);
        }
        $this->post('/login', ['username' => '0812 3456 7890', 'password' => '482916'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertStringContainsString('dikunci sementara', session('errors')->first('username'));

        $this->travel(16)->minutes();
        $this->post('/login', ['username' => '081234567890', 'password' => '482916'])->assertRedirect(route('home'));
    }

    public function test_ganti_pin_menolak_pin_lemah_dan_pengurus_tetap_password(): void
    {
        $m = $this->member('KP-0001', '081234567890');
        $u = User::create(['name' => 'A', 'username' => '081234567890', 'role' => 'anggota', 'password' => '482916']);
        $m->update(['user_id' => $u->id]);

        $this->actingAs($u)->get(route('password.edit'))->assertOk()->assertSee('Ganti PIN');
        $this->actingAs($u)->put(route('password.update'), ['current_password' => '482916', 'password' => '123456', 'password_confirmation' => '123456'])->assertSessionHasErrors('password');
        $this->actingAs($u)->put(route('password.update'), ['current_password' => '482916', 'password' => '12ab56', 'password_confirmation' => '12ab56'])->assertSessionHasErrors('password');
        $this->actingAs($u)->put(route('password.update'), ['current_password' => '482916', 'password' => '730591', 'password_confirmation' => '730591'])->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('730591', $u->fresh()->password));

        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $this->actingAs($admin)->get(route('password.edit'))->assertSee('Ganti Password');
        $this->actingAs($admin)->put(route('password.update'), ['current_password' => 'password123', 'password' => '730591', 'password_confirmation' => '730591'])->assertSessionHasErrors('password');
    }

    public function test_migrasi_mengubah_username_lama_menjadi_no_hp(): void
    {
        $a = $this->member('KP-0001', '0812 0000 1111');
        $b = $this->member('KP-0002', null);
        $ua = User::create(['name' => 'A', 'username' => 'kp-0001', 'role' => 'anggota', 'password' => 'lamaabc1']);
        $ub = User::create(['name' => 'B', 'username' => 'kp-0002', 'role' => 'anggota', 'password' => 'lamaabc2']);
        $a->update(['user_id' => $ua->id]);
        $b->update(['user_id' => $ub->id]);

        (require database_path('migrations/2026_12_02_000700_username_anggota_pakai_no_hp.php'))->up();
        $this->assertSame('081200001111', $ua->fresh()->username);
        $this->assertSame('kp-0002', $ub->fresh()->username);
        // password lama tetap berlaku
        $this->post('/login', ['username' => '081200001111', 'password' => 'lamaabc1'])->assertRedirect(route('home'));
    }
}
