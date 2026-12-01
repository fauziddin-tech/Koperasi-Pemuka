<?php

namespace Tests\Feature;

use App\Models\Installment;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\LoanService;
use App\Services\ReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppReminderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Loan $loan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $m = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Andi', 'no_hp' => '081234567890', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif']);
        $this->loan = $m->loans()->create(['pokok' => 1200000, 'bunga_persen' => 1, 'tenor' => 3, 'biaya_admin' => 0, 'status' => 'pengajuan', 'tanggal_pengajuan' => '2026-01-10']);
        app(LoanService::class)->setujui($this->loan, '2026-01-10', $this->admin->id); // jatuh tempo 10 Feb, 10 Mar, 10 Apr
        Setting::put(['wa_aktif' => 1, 'wa_provider' => 'fonnte', 'wa_token' => Crypt::encryptString('TOKEN-RAHASIA'), 'wa_hari' => '3,0', 'wa_ulang' => 7]);
    }

    private function fakeOk(): void
    {
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true, 'detail' => 'success! message in queue'])]);
    }

    private function run_(string $tgl): array
    {
        $this->travelTo(CarbonImmutable::parse($tgl.' 08:00:00'));

        return app(ReminderService::class)->jalankan();
    }

    public function test_jadwal_pengingat_h3_hari_h_dan_terlambat_tanpa_duplikat(): void
    {
        $this->fakeOk();
        $this->assertSame(0, $this->run_('2026-02-06')['terkirim']);              // H-4: belum
        $this->assertSame(1, $this->run_('2026-02-07')['terkirim']);              // H-3
        $this->assertSame(0, $this->run_('2026-02-07')['terkirim']);              // dijalankan ulang: tidak dobel
        $this->assertSame(0, $this->run_('2026-02-08')['terkirim']);              // H-2: sudah dapat H-3
        $this->assertSame(1, $this->run_('2026-02-10')['terkirim']);              // hari H
        $this->assertSame(1, $this->run_('2026-02-11')['terkirim']);              // terlambat 1 hari
        $this->assertSame(0, $this->run_('2026-02-15')['terkirim']);              // belum 7 hari
        $this->assertSame(1, $this->run_('2026-02-18')['terkirim']);              // ulang setelah 7 hari

        $this->assertSame(['h-3', 'h-0', 'telat', 'telat'], WaMessage::orderBy('id')->pluck('jenis')->all());
        Http::assertSent(fn ($req) => $req->url() === 'https://api.fonnte.com/send'
            && $req->header('Authorization')[0] === 'TOKEN-RAHASIA'
            && $req['target'] === '6281234567890'
            && str_contains($req['message'], 'Andi') && str_contains($req['message'], 'Rp 412.000'));
        $this->assertStringContainsString('LEWAT jatuh tempo 1 hari', WaMessage::where('jenis', 'telat')->first()->pesan);

        // setelah dibayar, tidak diingatkan lagi
        app(LoanService::class)->bayar($this->loan->fresh(), 1, '2026-02-19', 0, $this->admin->id);
        $this->assertSame(0, $this->run_('2026-02-26')['terkirim']);
    }

    public function test_terlewat_beberapa_hari_tetap_dikirim_sekali_dan_gagal_dicoba_ulang(): void
    {
        Http::fake(['api.fonnte.com/*' => Http::sequence()
            ->push(['status' => true])
            ->push(['status' => false, 'reason' => 'quota habis'])
            ->push(['status' => true])]);
        // proses tidak jalan sampai H-1: kirim H-3 (susulan) sekali saja
        $this->assertSame(1, $this->run_('2026-02-09')['terkirim']);
        $this->assertSame('h-3', WaMessage::first()->jenis);

        $h = $this->run_('2026-02-10');
        $this->assertSame([0, 1], [$h['terkirim'], $h['gagal']]);
        $this->assertSame(1, $this->run_('2026-02-10')['terkirim']);    // dicoba ulang
    }

    public function test_nonaktif_tanpa_hp_dan_mode_uji(): void
    {
        $this->fakeOk();
        Setting::put(['wa_aktif' => 0]);
        $this->assertTrue($this->run_('2026-02-10')['nonaktif']);
        Http::assertNothingSent();

        Setting::put(['wa_aktif' => 1]);
        $this->loan->member->update(['no_hp' => null]);
        $h = $this->run_('2026-02-10');
        $this->assertSame([0, 1], [$h['terkirim'], $h['tanpa_hp']]);

        $this->loan->member->update(['no_hp' => '0812 3456 7890']);
        Setting::put(['wa_provider' => 'uji']);
        $this->run_('2026-02-10');
        Http::assertNothingSent();
        $this->assertSame('uji', WaMessage::first()->status);
    }

    public function test_halaman_pengaturan_token_terenkripsi_dan_pesan_uji(): void
    {
        $this->actingAs($this->admin)->get(route('admin.wa.index'))->assertOk()->assertSee('Pengingat WhatsApp Otomatis')->assertDontSee('TOKEN-RAHASIA');

        $this->actingAs($this->admin)->put(route('admin.wa.update'), [
            'aktif' => 1, 'provider' => 'wablas', 'token' => 'abc.xyz', 'url' => 'https://jogja.wablas.com/', 'hari' => '5, 1,0', 'ulang' => 3,
            'template' => "Halo {nama}, {status} {jumlah}",
        ])->assertSessionHasNoErrors();
        $this->assertNotSame('abc.xyz', Setting::get('wa_token'));        // tersimpan terenkripsi
        $this->assertSame('abc.xyz', \App\Services\WhatsAppGateway::token());
        $this->assertSame([0, 1, 5], ReminderService::hariPengingat());
        $this->assertSame('https://jogja.wablas.com', Setting::get('wa_url'));

        // simpan tanpa token baru: token lama tetap
        $this->actingAs($this->admin)->put(route('admin.wa.update'), ['aktif' => 1, 'provider' => 'wablas', 'token' => '', 'url' => 'https://jogja.wablas.com', 'hari' => '3,0', 'ulang' => 7, 'template' => 'x {nama}']);
        $this->assertSame('abc.xyz', \App\Services\WhatsAppGateway::token());

        Http::fake(['jogja.wablas.com/*' => Http::response(['status' => true])]);
        $this->actingAs($this->admin)->post(route('admin.wa.test'), ['no_hp' => '0811111111'])->assertSessionHas('success');
        Http::assertSent(fn ($req) => $req->url() === 'https://jogja.wablas.com/api/send-message' && $req['phone'] === '62811111111');

        $this->actingAs($this->admin)->put(route('admin.wa.update'), ['provider' => 'fonnte', 'hari' => '3;0', 'ulang' => 7, 'template' => 'x'])->assertSessionHasErrors('hari');

        $bendahara = User::create(['name' => 'B', 'username' => 'b', 'role' => 'bendahara', 'password' => 'password123']);
        $this->actingAs($bendahara)->get(route('admin.wa.index'))->assertForbidden();
    }

    public function test_endpoint_cron_dilindungi_token(): void
    {
        $this->fakeOk();
        config(['app.deploy_token' => str_repeat('k', 40)]);
        $this->post('/_cron/pengingat')->assertForbidden();
        $this->post('/_cron/pengingat', [], ['X-Deploy-Token' => str_repeat('x', 40)])->assertForbidden();
        $this->travelTo('2026-02-07 08:00:00');
        $this->post('/_cron/pengingat', [], ['X-Deploy-Token' => str_repeat('k', 40)])->assertOk()->assertSee('Terkirim: 1');
        $this->artisan('koperasi:pengingat-wa')->assertSuccessful();
        $this->assertSame(1, WaMessage::count());
    }
}
