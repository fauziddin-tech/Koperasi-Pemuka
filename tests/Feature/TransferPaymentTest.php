<?php

namespace Tests\Feature;

use App\Models\Installment;
use App\Models\Loan;
use App\Models\Member;
use App\Models\PaymentConfirmation;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\FinanceService;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TransferPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $userAndi;

    private Member $andi;

    private Loan $loan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $this->andi = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Andi', 'no_hp' => '081234567890', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif']);
        $this->userAndi = User::create(['name' => 'Andi', 'username' => 'kp-0001', 'role' => 'anggota', 'password' => 'password123']);
        $this->andi->update(['user_id' => $this->userAndi->id]);
        $this->loan = $this->andi->loans()->create(['pokok' => 1200000, 'bunga_persen' => 1, 'tenor' => 3, 'biaya_admin' => 0, 'status' => 'pengajuan', 'tanggal_pengajuan' => today()->subMonth()]);
        app(LoanService::class)->setujui($this->loan, today()->subMonth()->toDateString(), $this->admin->id); // 412.000/bln
        Setting::put(['rekening' => json_encode([['bank' => 'BRI', 'nomor' => '0123-01-000123-56-7', 'nama' => 'Koperasi Pemuka']])]);
    }

    protected function tearDown(): void
    {
        foreach (PaymentConfirmation::all() as $c) {
            @unlink($c->buktiFullPath());
        }
        parent::tearDown();
    }

    private function jpeg(): UploadedFile
    {
        $im = imagecreatetruecolor(2400, 1200);
        ob_start();
        imagejpeg($im, null, 90);

        return UploadedFile::fake()->createWithContent('bukti.jpg', (string) ob_get_clean());
    }

    private function kirim(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->userAndi)->post(route('anggota.transfer.store', $this->loan), $extra + [
            'jumlah_angsuran' => 2, 'rekening_tujuan' => 'BRI 0123-01-000123-56-7 a.n. Koperasi Pemuka',
            'tanggal_transfer' => today()->toDateString(), 'jumlah_transfer' => '824.000', 'bank_pengirim' => 'BCA',
            'nama_pengirim' => 'Andi', 'bukti' => $this->jpeg(),
        ]);
    }

    public function test_alur_konfirmasi_transfer_diterima(): void
    {
        Setting::put(['wa_aktif' => 1, 'wa_provider' => 'fonnte', 'wa_token' => Crypt::encryptString('T'), 'no_wa_koperasi' => '081999999999']);
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true])]);

        $this->actingAs($this->userAndi)->get(route('anggota.transfer.create', $this->loan))->assertOk()
            ->assertSee('0123-01-000123-56-7')->assertSee('Rp 412.000')->assertSee('Rp 824.000');
        $this->kirim()->assertRedirect(route('anggota.pinjaman.show', $this->loan));

        $c = PaymentConfirmation::first();
        $this->assertSame(['menunggu', 2, 824000, 824000], [$c->status, $c->jumlah_angsuran, $c->jumlah_tagihan, $c->jumlah_transfer]);
        [$w] = getimagesize($c->buktiFullPath());
        $this->assertSame(1600, $w);                                                        // diperkecil
        Http::assertSent(fn ($r) => $r['target'] === '6281999999999' && str_contains($r['message'], 'Konfirmasi transfer baru'));

        // tidak bisa kirim lagi selama masih menunggu
        $this->kirim()->assertSessionHas('error');
        $this->assertSame(1, PaymentConfirmation::count());

        // pengurus melihat & menerima
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('konfirmasi transfer angsuran menunggu');
        $this->actingAs($this->admin)->get(route('admin.transfers.index'))->assertOk()->assertSee('Andi');
        $this->actingAs($this->admin)->get(route('admin.transfers.show', $c))->assertOk()->assertSee('Terima Pembayaran');
        $this->actingAs($this->admin)->get(route('transfer.bukti', $c))->assertOk();
        $this->actingAs($this->admin)->post(route('admin.transfers.approve', $c), ['jumlah_angsuran' => 2, 'denda' => '0'])->assertRedirect(route('admin.transfers.index'));

        $c->refresh();
        $this->assertSame('diterima', $c->status);
        $paid = Installment::whereNotNull('tanggal_bayar')->orderBy('angsuran_ke')->get();
        $this->assertSame([1, 2], $paid->pluck('angsuran_ke')->all());
        $this->assertSame(['transfer', 'transfer'], $paid->pluck('metode')->all());
        $this->assertSame($c->id, $paid->first()->payment_confirmation_id);
        $this->assertSame(today()->toDateString(), $paid->first()->tanggal_bayar->toDateString());
        $this->assertSame(412000, $this->loan->fresh('installments')->sisaTagihan());
        Http::assertSent(fn ($r) => $r['target'] === '6281234567890' && str_contains($r['message'], 'sudah DITERIMA'));
        $this->assertTrue(WaMessage::where('jenis', 'transfer-ok')->exists());

        // tidak bisa diproses dua kali; pembayaran via transfer tidak bisa dibatalkan dari jadwal
        $this->actingAs($this->admin)->post(route('admin.transfers.approve', $c), ['jumlah_angsuran' => 1])->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.installments.cancel', $paid->last()))->assertSessionHas('error');

        // kas ikut bertambah (Kas & Bank)
        $this->assertSame(-1200000 + 824000, app(FinanceService::class)->saldoKas(today()->toDateString()));

        // bisa kirim lagi untuk angsuran terakhir
        $this->actingAs($this->userAndi)->get(route('anggota.pinjaman.show', $this->loan))->assertSee('Diterima')->assertSee('(transfer)');
    }

    public function test_konfirmasi_ditolak_dan_hak_akses_bukti(): void
    {
        $this->kirim(['jumlah_transfer' => '400.000']);
        $c = PaymentConfirmation::first();
        $this->actingAs($this->admin)->get(route('admin.transfers.show', $c))->assertSee('selisih');

        $lain = User::create(['name' => 'Budi', 'username' => 'kp-0002', 'role' => 'anggota', 'password' => 'password123']);
        Member::create(['no_anggota' => 'KP-0002', 'nama' => 'Budi', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif', 'user_id' => $lain->id]);
        $this->actingAs($lain)->get(route('transfer.bukti', $c))->assertForbidden();
        $this->actingAs($lain)->get(route('anggota.transfer.create', $this->loan))->assertNotFound();
        $this->actingAs($this->userAndi)->get(route('transfer.bukti', $c))->assertOk();

        $this->actingAs($this->admin)->post(route('admin.transfers.reject', $c), ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->actingAs($this->admin)->post(route('admin.transfers.reject', $c), ['alasan' => 'Nominal kurang'])->assertRedirect();
        $this->assertSame('ditolak', $c->fresh()->status);
        $this->assertSame(0, Installment::whereNotNull('tanggal_bayar')->count());
        $this->actingAs($this->admin)->get(route('admin.transfers.show', $c))->assertSee('Kabari anggota via WA');

        // setelah ditolak, anggota boleh kirim ulang
        $this->kirim()->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, PaymentConfirmation::count());
    }

    public function test_validasi_file_dan_rekening(): void
    {
        $this->kirim(['bukti' => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;')])->assertSessionHas('error');
        $this->kirim(['bukti' => UploadedFile::fake()->createWithContent('x.exe', 'MZ')])->assertSessionHasErrors('bukti');
        $this->kirim(['rekening_tujuan' => 'Rekening palsu'])->assertSessionHasErrors('rekening_tujuan');
        $this->assertSame(0, PaymentConfirmation::count());

        $this->kirim(['bukti' => UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n%test")])->assertSessionHasNoErrors();
        $this->assertTrue(PaymentConfirmation::first()->buktiIsPdf());

        Setting::put(['rekening' => '[]']);
        $this->actingAs($this->userAndi)->get(route('anggota.transfer.create', $this->loan))->assertSee('menunggu pengecekan');
    }

    public function test_pengaturan_rekening_dan_metode_bayar_tunai(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'nama_koperasi' => 'KSP', 'simpanan_pokok' => '100.000', 'simpanan_wajib' => '50.000', 'bunga_pinjaman' => 1.5,
            'biaya_admin_persen' => 1, 'maks_tenor' => 24, 'maks_pinjaman' => '10.000.000',
            'shu_jasa_modal' => 25, 'shu_jasa_usaha' => 25, 'shu_cadangan' => 30, 'shu_lainnya' => 20,
            'rekening' => [['bank' => 'BSI', 'nomor' => '7123456789', 'nama' => 'Kop'], ['bank' => '', 'nomor' => '', 'nama' => ''], ['bank' => 'DANA', 'nomor' => '0812-111', 'nama' => '']],
        ])->assertSessionHasNoErrors();
        $this->assertSame(['BSI 7123456789 a.n. Kop', 'DANA 0812-111'], array_map([PaymentConfirmation::class, 'rekeningLabel'], PaymentConfirmation::rekeningKoperasi()));

        $this->actingAs($this->admin)->post(route('admin.loans.pay', $this->loan), ['jumlah_angsuran' => 1, 'tanggal' => today()->toDateString(), 'denda' => '0', 'metode' => 'transfer']);
        $this->assertSame('transfer', Installment::whereNotNull('tanggal_bayar')->first()->metode);
        $this->actingAs($this->admin)->get(route('admin.loans.show', $this->loan))->assertOk()->assertSee('transfer');
    }
}
