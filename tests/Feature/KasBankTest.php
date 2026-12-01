<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\CashEntry;
use App\Models\Installment;
use App\Models\KasAccount;
use App\Models\KasTransfer;
use App\Models\Member;
use App\Models\Saving;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\LoanService;
use App\Services\RatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KasBankTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $tunai;

    private KasAccount $bri;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $this->tunai = KasAccount::tunaiId();
        $this->bri = KasAccount::create(['nama' => 'BRI 123', 'jenis' => 'bank', 'bank' => 'BRI', 'nomor' => '123', 'aktif' => true, 'tampil_transfer' => true]);
    }

    public function test_saldo_terpisah_per_akun_dan_jumlahnya_sama_dengan_total_kas(): void
    {
        $f = app(FinanceService::class);
        $m = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Andi', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif']);
        $hari = today()->subDays(10)->toDateString();

        // simpanan: lama tanpa akun (= tunai) & via form ke bank
        Saving::create(['member_id' => $m->id, 'jenis' => 'pokok', 'tipe' => 'setor', 'jumlah' => 3000000, 'tanggal' => $hari]);
        $this->actingAs($this->admin)->post(route('admin.savings.store'), ['member_id' => $m->id, 'jenis' => 'sukarela', 'tipe' => 'setor', 'jumlah' => '2.000.000', 'tanggal' => $hari, 'kas_account_id' => $this->bri->id])->assertSessionHasNoErrors();

        // pinjaman 1.000.000 dicairkan dari bank, admin 10.000 dipotong
        $loan = $m->loans()->create(['pokok' => 1000000, 'bunga_persen' => 1, 'tenor' => 2, 'biaya_admin' => 10000, 'status' => 'pengajuan', 'tanggal_pengajuan' => $hari]);
        $this->actingAs($this->admin)->post(route('admin.loans.approve', $loan), ['tanggal_cair' => $hari, 'kas_account_id' => $this->bri->id])->assertSessionHas('success');
        // angsuran 1 tunai, angsuran 2 ke bank
        $this->actingAs($this->admin)->post(route('admin.loans.pay', $loan), ['jumlah_angsuran' => 1, 'tanggal' => today()->toDateString(), 'denda' => '0', 'kas_account_id' => $this->tunai]);
        $this->actingAs($this->admin)->post(route('admin.loans.pay', $loan), ['jumlah_angsuran' => 1, 'tanggal' => today()->toDateString(), 'denda' => '5.000', 'kas_account_id' => $this->bri->id]);
        $this->assertSame(['tunai', 'transfer'], Installment::orderBy('angsuran_ke')->pluck('metode')->all());

        // kas umum biaya dari tunai, inventaris dibeli dari bank lalu dijual ke tunai
        $this->actingAs($this->admin)->post(route('admin.cash.store'), ['kategori' => 'biaya_operasional', 'jumlah' => '50.000', 'tanggal' => $hari, 'keterangan' => 'ATK', 'kas_account_id' => $this->tunai]);
        $as = Asset::create(['kode' => 'INV-0001', 'nama' => 'Printer', 'kategori' => 'elektronik', 'tanggal_perolehan' => $hari, 'harga_perolehan' => 800000, 'sumber' => 'beli', 'umur_bulan' => 48, 'kas_beli_id' => $this->bri->id]);
        $this->actingAs($this->admin)->post(route('admin.assets.dispose', $as), ['cara_dilepas' => 'dijual', 'tanggal_dilepas' => today()->toDateString(), 'nilai_jual' => '700.000', 'kas_jual_id' => $this->tunai])->assertSessionHas('success');

        // pindah buku tunai -> bank 1.000.000
        $this->actingAs($this->admin)->post(route('admin.kas.transfer'), ['dari_id' => $this->tunai, 'ke_id' => $this->bri->id, 'jumlah' => '1.000.000', 'tanggal' => today()->toDateString()])->assertSessionHas('success');

        $tgl = today()->toDateString();
        $mut = $f->mutasiPerAkun(null, $tgl);
        $tunai = 3000000 + 510000 - 50000 + 700000 - 1000000;              // pokok, angsuran-1 (500.000 + bunga 10.000), ATK, jual printer, pindah
        $bank = 2000000 - 990000 + 510000 + 5000 - 800000 + 1000000;       // sukarela, cair bersih, angsuran-2 + denda, beli printer, pindah
        $this->assertSame($tunai, $mut[$this->tunai]);
        $this->assertSame($bank, $mut[$this->bri->id]);
        $this->assertSame($f->saldoKas($tgl), $tunai + $bank);
        $this->assertSame(['tunai' => $tunai, 'bank' => $bank, 'total' => $tunai + $bank], $f->saldoTunaiBank($tgl));

        // buku kas bank: saldo akhir sama dengan saldo akun
        $buku = $f->bukuKas($this->bri, today()->startOfMonth()->subMonth()->toDateString(), today()->endOfMonth()->toDateString());
        $this->assertSame($bank, $buku['saldo_akhir']);
        $this->assertSame(0, $buku['saldo_awal']);
        $this->assertSame(collect($buku['rows'])->last()['saldo'], $bank);

        // neraca RAT tetap seimbang & kas terpisah
        $rat = app(RatService::class)->build((int) today()->format('Y'));
        $this->assertSame($rat['neraca']['ini']['total_aktiva'], $rat['neraca']['ini']['total_pasiva']);
        $this->assertSame([$tunai, $bank], [$rat['neraca']['ini']['kas_tunai'], $rat['neraca']['ini']['kas_bank']]);

        // halaman
        $this->actingAs($this->admin)->get(route('admin.kas.index'))->assertOk()->assertSee('Saldo per Akun')->assertSee('BRI 123');
        $this->actingAs($this->admin)->get(route('admin.kas.buku', [$this->bri, 'bulan' => today()->format('Y-m')]))->assertOk()->assertSee('Pindah buku dari Kas Tunai');
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('Tunai '.rp($tunai));
        $this->actingAs($this->admin)->get(route('admin.reports.bulanan'))->assertOk()->assertSee('Saldo per Akun Kas');
        $this->actingAs($this->admin)->get(route('admin.reports.rat', ['tahun' => today()->format('Y')]))->assertOk()->assertSee('Bank / e-wallet');
    }

    public function test_aturan_pindah_buku_dan_kelola_akun(): void
    {
        CashEntry::create(['tipe' => 'masuk', 'kategori' => 'modal', 'jumlah' => 100000, 'tanggal' => today(), 'keterangan' => 'Hibah', 'kas_account_id' => $this->tunai]);
        // melebihi saldo / akun sama ditolak
        $this->actingAs($this->admin)->post(route('admin.kas.transfer'), ['dari_id' => $this->tunai, 'ke_id' => $this->bri->id, 'jumlah' => '200.000', 'tanggal' => today()->toDateString()])->assertSessionHasErrors('jumlah');
        $this->actingAs($this->admin)->post(route('admin.kas.transfer'), ['dari_id' => $this->tunai, 'ke_id' => $this->tunai, 'jumlah' => '1.000', 'tanggal' => today()->toDateString()])->assertSessionHasErrors('ke_id');
        $this->actingAs($this->admin)->post(route('admin.kas.transfer'), ['dari_id' => $this->tunai, 'ke_id' => $this->bri->id, 'jumlah' => '60.000', 'tanggal' => today()->toDateString()])->assertSessionHasNoErrors();

        // rekening bersaldo tidak bisa dinonaktifkan
        $this->actingAs($this->admin)->put(route('admin.kas.akun.update', $this->bri), ['bank' => 'BRI', 'nomor' => '123', 'aktif' => 0])->assertSessionHas('error');
        $this->assertTrue($this->bri->fresh()->aktif);

        // bendahara boleh pindah buku, tidak boleh kelola akun / hapus pindah buku
        $bend = User::create(['name' => 'B', 'username' => 'bend', 'role' => 'bendahara', 'password' => 'password123']);
        $this->actingAs($bend)->get(route('admin.kas.index'))->assertOk()->assertDontSee('Kelola Akun');
        $this->actingAs($bend)->post(route('admin.kas.akun.store'), ['bank' => 'X', 'nomor' => '1'])->assertForbidden();
        $this->actingAs($bend)->delete(route('admin.kas.transfer.destroy', KasTransfer::first()))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('admin.kas.transfer.destroy', KasTransfer::first()))->assertSessionHas('success');

        // nama Kas Tunai bisa diubah, tetap aktif
        $this->actingAs($this->admin)->put(route('admin.kas.akun.update', $this->tunai), ['nama' => 'Kas Bendahara', 'aktif' => 0])->assertSessionHas('success');
        $this->assertSame(['Kas Bendahara', true], [KasAccount::find($this->tunai)->nama, KasAccount::find($this->tunai)->aktif]);
    }

    public function test_migrasi_memindahkan_rekening_dari_pengaturan(): void
    {
        $mig = require database_path('migrations/2026_12_02_000800_create_kas_accounts.php');
        $mig->down();
        DB::table('settings')->updateOrInsert(['key' => 'rekening'], ['value' => json_encode([['bank' => 'BSI', 'nomor' => '777', 'nama' => 'Kop'], ['bank' => '', 'nomor' => '']])]);
        $m = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'A', 'tanggal_masuk' => '2026-01-01', 'status' => 'aktif']);
        $loan = $m->loans()->create(['pokok' => 100000, 'bunga_persen' => 1, 'tenor' => 1, 'status' => 'aktif', 'tanggal_pengajuan' => '2026-01-01', 'tanggal_cair' => '2026-01-01']);
        DB::table('installments')->insert(['loan_id' => $loan->id, 'angsuran_ke' => 1, 'jatuh_tempo' => '2026-02-01', 'pokok' => 100000, 'bunga' => 1000, 'tanggal_bayar' => '2026-02-01', 'metode' => 'transfer', 'created_at' => now(), 'updated_at' => now()]);
        $mig->up();

        $this->assertSame(['tunai', 'bank'], KasAccount::orderBy('id')->pluck('jenis')->all());
        $bsi = KasAccount::where('jenis', 'bank')->first();
        $this->assertSame(['BSI', '777', 'Kop', true], [$bsi->bank, $bsi->nomor, $bsi->atas_nama, $bsi->tampil_transfer]);
        $this->assertSame($bsi->id, (int) DB::table('installments')->value('kas_account_id'));
    }
}
