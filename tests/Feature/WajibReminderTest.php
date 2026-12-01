<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Saving;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\ReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WajibReminderTest extends TestCase
{
    use RefreshDatabase;

    private Member $andi;

    private Member $budi;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true])]);
        Setting::put([
            'simpanan_wajib' => 50000, 'wa_provider' => 'fonnte', 'wa_token' => Crypt::encryptString('T'),
            'wa_aktif' => 0, 'wa_wajib_aktif' => 1, 'wa_wajib_tanggal' => 5, 'wa_wajib_ulang' => 20,
        ]);
        $this->andi = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Andi', 'no_hp' => '081111111111', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif']);
        $this->budi = Member::create(['no_anggota' => 'KP-0002', 'nama' => 'Budi', 'no_hp' => '082222222222', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif']);
        Member::create(['no_anggota' => 'KP-0003', 'nama' => 'Citra Keluar', 'no_hp' => '083333333333', 'tanggal_masuk' => '2026-01-01', 'tanggal_keluar' => '2026-02-01', 'status' => 'keluar']);
        Member::create(['no_anggota' => 'KP-0004', 'nama' => 'Dedi Baru', 'no_hp' => '084444444444', 'tanggal_masuk' => '2026-03-10', 'status' => 'aktif']);
        // Januari & Februari: Andi bayar, Budi tidak
        foreach (['2026-01', '2026-02'] as $p) {
            Saving::create(['member_id' => $this->andi->id, 'jenis' => 'wajib', 'tipe' => 'setor', 'jumlah' => 50000, 'tanggal' => $p.'-03', 'periode' => $p]);
        }
    }

    private function run_(string $tgl): array
    {
        $this->travelTo(CarbonImmutable::parse($tgl.' 08:00:00'));

        return app(ReminderService::class)->jalankan();
    }

    public function test_pengingat_wajib_tanggal_5_dan_20_hanya_yang_belum_bayar(): void
    {
        $this->assertSame(0, $this->run_('2026-03-04')['terkirim']);   // sebelum tanggal 5
        $h = $this->run_('2026-03-05');
        $this->assertSame(2, $h['terkirim']);                          // Andi & Budi (Citra keluar, Dedi belum masuk)
        $this->assertSame(0, $this->run_('2026-03-06')['terkirim']);   // tidak dobel

        // Andi membayar Maret -> tidak diingatkan lagi pada pengingat kedua
        Saving::create(['member_id' => $this->andi->id, 'jenis' => 'wajib', 'tipe' => 'setor', 'jumlah' => 50000, 'tanggal' => '2026-03-10', 'periode' => '2026-03']);
        $this->assertSame(1, $this->run_('2026-03-19')['terkirim']);   // Dedi (anggota baru 10 Maret) dapat pengingat pertama
        $this->assertSame(0, $this->run_('2026-03-19')['terkirim']);
        $h = $this->run_('2026-03-20');
        $this->assertSame(2, $h['terkirim']);                          // pengingat kedua: Budi + Dedi
        $this->assertSame(0, $this->run_('2026-03-25')['terkirim']);

        // bulan berikutnya mulai lagi
        $this->assertSame(3, $this->run_('2026-04-05')['terkirim']);

        $this->assertSame(['wajib-1', 'wajib-1', 'wajib-1', 'wajib-2', 'wajib-2', 'wajib-1', 'wajib-1', 'wajib-1'], WaMessage::orderBy('id')->pluck('jenis')->all());
        $this->assertSame(0, WaMessage::where('member_id', Member::firstWhere('nama', 'Citra Keluar')->id)->count());
    }

    public function test_pesan_menyebut_tunggakan_bulan_sebelumnya(): void
    {
        $this->run_('2026-03-05');
        $budi = WaMessage::where('member_id', $this->budi->id)->first()->pesan;
        $this->assertStringContainsString('simpanan wajib bulan Maret 2026 sebesar Rp 50.000', $budi);
        $this->assertStringContainsString('3 bulan', $budi);
        $this->assertStringContainsString('Rp 150.000', $budi);
        $andi = WaMessage::where('member_id', $this->andi->id)->first()->pesan;
        $this->assertStringNotContainsString('Total simpanan wajib yang belum tercatat', $andi);
        Http::assertSent(fn ($r) => $r['target'] === '6282222222222' && str_contains($r['message'], 'Budi'));
    }

    public function test_angsuran_dan_wajib_bisa_diaktifkan_terpisah(): void
    {
        Setting::put(['wa_wajib_aktif' => 0]);
        $this->assertTrue($this->run_('2026-03-05')['nonaktif']);
        Setting::put(['wa_aktif' => 1]);
        $h = $this->run_('2026-03-05');
        $this->assertFalse($h['nonaktif']);
        $this->assertSame(0, $h['terkirim']);                          // angsuran aktif, tapi tidak ada pinjaman
        Setting::put(['wa_wajib_ulang' => 0, 'wa_wajib_aktif' => 1]);
        $this->assertSame(2, $this->run_('2026-03-05')['terkirim']);
        $this->assertSame(1, $this->run_('2026-03-25')['terkirim']);   // hanya Dedi (anggota baru), tanpa pengingat kedua
        $this->assertSame(0, $this->run_('2026-03-26')['terkirim']);
    }

    public function test_pengaturan_dan_tombol_wa_manual(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $this->actingAs($admin)->get(route('admin.wa.index'))->assertOk()->assertSee('Pengingat Simpanan Wajib Bulanan');
        $this->actingAs($admin)->put(route('admin.wa.wajib.update'), ['wajib_aktif' => 1, 'wajib_tanggal' => 10, 'wajib_ulang' => 5, 'wajib_template' => 'x'])
            ->assertSessionHasErrors('wajib_ulang');
        $this->actingAs($admin)->put(route('admin.wa.wajib.update'), ['wajib_aktif' => 1, 'wajib_tanggal' => 3, 'wajib_ulang' => 0, 'wajib_template' => 'Halo {nama} {periode} {nominal}'])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, (int) Setting::get('wa_wajib_tanggal'));

        $this->travelTo('2026-03-15');
        $this->actingAs($admin)->get(route('admin.savings.massal', ['periode' => '2026-03']))->assertOk()
            ->assertSee('https://wa.me/6282222222222', false);
    }
}
