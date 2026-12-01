<?php

namespace Tests\Feature;

use App\Models\Installment;
use App\Models\Member;
use App\Models\Saving;
use App\Models\User;
use App\Services\LoanService;
use App\Support\SlipCode;
use App\Support\Terbilang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlipTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $userAndi;

    private Member $andi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Bu Bendahara', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $this->andi = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Andi Wijaya', 'blok' => 'A', 'no_rumah' => '1', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif']);
        $this->userAndi = User::create(['name' => 'Andi', 'username' => '081200000001', 'role' => 'anggota', 'password' => '482916']);
        $this->andi->update(['user_id' => $this->userAndi->id]);
    }

    public function test_terbilang(): void
    {
        $this->assertSame('nol rupiah', Terbilang::rupiah(0));
        $this->assertSame('seratus lima belas ribu rupiah', Terbilang::rupiah(115000));
        $this->assertSame('satu juta dua ratus lima puluh ribu rupiah', Terbilang::rupiah(1250000));
        $this->assertSame('dua juta seribu satu rupiah', Terbilang::rupiah(2001001));
        $this->assertSame('sebelas juta seratus ribu rupiah', Terbilang::rupiah(11100000));
    }

    public function test_slip_setoran_berisi_saldo_setelah_transaksi_dan_bisa_diverifikasi(): void
    {
        $a = Saving::create(['member_id' => $this->andi->id, 'jenis' => 'wajib', 'tipe' => 'setor', 'jumlah' => 50000, 'tanggal' => '2026-01-05', 'periode' => '2026-01', 'created_by' => $this->admin->id]);
        $b = Saving::create(['member_id' => $this->andi->id, 'jenis' => 'wajib', 'tipe' => 'setor', 'jumlah' => 50000, 'tanggal' => '2026-02-05', 'periode' => '2026-02', 'created_by' => $this->admin->id]);
        Saving::create(['member_id' => $this->andi->id, 'jenis' => 'sukarela', 'tipe' => 'setor', 'jumlah' => 1000000, 'tanggal' => '2026-03-01']);

        // slip Januari menunjukkan saldo per saat itu, bukan saldo sekarang
        $res = $this->actingAs($this->admin)->get(route('slip.simpanan', $a));
        $res->assertOk()->assertSee('BUKTI SETORAN SIMPANAN')->assertSee('ST-20260105-'.str_pad((string) $a->id, 5, '0', STR_PAD_LEFT))
            ->assertSee('Andi Wijaya')->assertSee('Lima puluh ribu rupiah')->assertSee('Januari 2026')->assertSee('Bu Bendahara')->assertSee('<svg', false);
        $this->assertStringContainsString('Rp 50.000', $res->getContent());
        $res2 = $this->actingAs($this->admin)->get(route('slip.simpanan', [$b, 'ukuran' => '58']))->assertOk()->assertSee('w58', false);
        $this->assertMatchesRegularExpression('/Saldo Simpanan Wajib.*?Rp 100\.000/s', $res2->getContent());

        // anggota ybs boleh; anggota lain tidak
        $this->actingAs($this->userAndi)->get(route('slip.simpanan', $a))->assertOk();
        $lain = User::create(['name' => 'B', 'username' => '081200000002', 'role' => 'anggota', 'password' => '482916']);
        Member::create(['no_anggota' => 'KP-0002', 'nama' => 'Budi', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif', 'user_id' => $lain->id]);
        $this->actingAs($lain)->get(route('slip.simpanan', $a))->assertForbidden();

        // verifikasi QR publik
        auth()->logout();
        $this->get(route('slip.verifikasi', SlipCode::simpanan($a->id)))->assertOk()->assertSee('Slip asli')->assertSee('Rp 50.000');
        $this->get('/verifikasi-slip/s'.$a->id.'-000000000000')->assertNotFound();
        $this->get(route('slip.verifikasi', SlipCode::simpanan($b->id)).'x')->assertNotFound();
        // transaksi dihapus -> slip tidak dikenali
        $kode = SlipCode::simpanan($b->id);
        $b->delete();
        $this->get(route('slip.verifikasi', $kode))->assertNotFound();
    }

    public function test_slip_angsuran_beberapa_sekaligus(): void
    {
        $loan = $this->andi->loans()->create(['pokok' => 1200000, 'bunga_persen' => 1, 'tenor' => 3, 'biaya_admin' => 0, 'status' => 'pengajuan', 'tanggal_pengajuan' => '2026-01-10']);
        app(LoanService::class)->setujui($loan, '2026-01-10', $this->admin->id);
        $paid = app(LoanService::class)->bayar($loan->fresh(), 2, '2026-03-12', 5000, $this->admin->id);
        $ids = collect($paid)->pluck('id')->all();

        $this->actingAs($this->admin)->post(route('admin.loans.pay', $loan), ['jumlah_angsuran' => 1, 'tanggal' => '2026-04-10', 'denda' => '0'])
            ->assertSessionHas('bukti_angsuran');
        $res = $this->actingAs($this->admin)->get(route('slip.angsuran', ['ids' => $ids]));
        $res->assertOk()->assertSee('BUKTI PEMBAYARAN ANGSURAN')->assertSee('Angsuran ke-1/3')->assertSee('Angsuran ke-2/3')->assertSee('Denda keterlambatan')
            ->assertSee('Delapan ratus dua puluh sembilan ribu rupiah');     // 2 x 412.000 + 5.000
        $this->assertMatchesRegularExpression('/Sisa tagihan.*?Rp 412\.000/s', $res->getContent());   // per saat slip dibuat
        $this->assertMatchesRegularExpression('/Status pinjaman.*?Berjalan/s', $res->getContent());

        $last = Installment::where('angsuran_ke', 3)->first();
        $this->actingAs($this->admin)->get(route('slip.angsuran', ['ids' => [$last->id], 'ukuran' => '80']))->assertOk()->assertSee('LUNAS');

        // angsuran belum dibayar / campuran pinjaman ditolak
        $loan2 = $this->andi->loans()->create(['pokok' => 100000, 'bunga_persen' => 1, 'tenor' => 1, 'status' => 'pengajuan', 'tanggal_pengajuan' => '2026-01-10']);
        app(LoanService::class)->setujui($loan2, '2026-01-10', $this->admin->id);
        $unpaid = $loan2->fresh()->installments->first();
        $this->actingAs($this->admin)->get(route('slip.angsuran', ['ids' => [$unpaid->id]]))->assertNotFound();
        app(LoanService::class)->bayar($loan2->fresh(), 1, '2026-02-10', 0, $this->admin->id);
        $this->actingAs($this->admin)->get(route('slip.angsuran', ['ids' => [$ids[0], $unpaid->id]]))->assertNotFound();

        $this->actingAs($this->userAndi)->get(route('anggota.pinjaman.show', $loan))->assertSee(route('slip.angsuran', ['ids' => [$ids[0]]]), false);
        auth()->logout();
        $this->get(route('slip.verifikasi', SlipCode::angsuran($ids)))->assertOk()->assertSee('Rp 829.000');
    }
}
