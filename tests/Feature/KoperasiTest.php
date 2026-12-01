<?php

namespace Tests\Feature;

use App\Models\CashEntry;
use App\Models\Installment;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Saving;
use App\Models\ShuPeriod;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\LoanService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KoperasiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
    }

    private function member(array $attr = []): Member
    {
        return Member::create($attr + [
            'no_anggota' => Member::nomorBerikutnya(), 'nama' => 'Warga '.uniqid(), 'blok' => 'A', 'no_rumah' => '1',
            'no_hp' => '081234567890', 'tanggal_masuk' => today()->subYear(), 'status' => 'aktif',
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Masuk');
        $this->get('/saya')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Masuk');
    }

    public function test_login_dengan_username(): void
    {
        $this->admin();
        $this->post('/login', ['username' => 'ADMIN', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->post('/login', ['username' => 'ADMIN', 'password' => 'password123'])->assertRedirect(route('home'));
        $this->get('/')->assertRedirect(route('admin.dashboard'));
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        User::create(['name' => 'X', 'username' => 'x', 'role' => 'bendahara', 'password' => 'password123', 'is_active' => false]);
        $this->post('/login', ['username' => 'x', 'password' => 'password123'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_semua_halaman_pengurus_tampil(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = User::where('username', 'admin')->first();
        $loan = Loan::where('status', 'aktif')->first();
        $pengajuan = Loan::where('status', 'pengajuan')->first();
        $member = Member::first();
        app(\App\Services\ShuService::class)->hitung((int) today()->format('Y'), ['jasa_modal' => 25, 'jasa_usaha' => 25, 'cadangan' => 30, 'lainnya' => 20], $admin->id);

        $urls = [
            route('admin.dashboard'), route('admin.members.index'), route('admin.members.create'),
            route('admin.members.show', $member), route('admin.members.edit', $member),
            route('admin.savings.index'), route('admin.savings.create'), route('admin.savings.create', ['tipe' => 'tarik']),
            route('admin.savings.massal'), route('admin.loans.index'), route('admin.loans.index', ['status' => 'semua']),
            route('admin.loans.create'), route('admin.loans.show', $loan), route('admin.loans.show', $pengajuan),
            route('admin.loans.tagihan'), route('admin.cash.index'), route('admin.reports.bulanan'),
            route('admin.reports.saldo'), route('admin.shu.index'), route('admin.shu.show', ShuPeriod::first()),
            route('admin.settings.edit'), route('admin.users.index'), route('admin.logs'), route('password.edit'),
        ];
        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.reports.saldo.csv'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_semua_halaman_portal_anggota_tampil(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('username', '081234567801')->first();
        $loan = $user->member->loans()->first();
        foreach ([route('anggota.dashboard'), route('anggota.simpanan'), route('anggota.pinjaman'), route('anggota.pinjaman.show', $loan), route('anggota.pinjaman.ajukan'), route('anggota.shu')] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_hak_akses_per_peran(): void
    {
        $this->seed(DemoSeeder::class);
        $anggota = User::where('username', '081234567801')->first();
        $bendahara = User::where('username', 'bendahara')->first();

        $this->actingAs($anggota)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($bendahara)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($bendahara)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($bendahara)->delete(route('admin.savings.destroy', Saving::first()))->assertForbidden();
        $this->actingAs($bendahara)->get(route('anggota.dashboard'))->assertForbidden();

        // Anggota tidak boleh melihat pinjaman anggota lain
        $lain = Loan::whereHas('member', fn ($q) => $q->where('no_anggota', 'KP-0003'))->first();
        $this->actingAs($anggota)->get(route('anggota.pinjaman.show', $lain))->assertNotFound();
    }

    public function test_tambah_anggota_dengan_simpanan_pokok_dan_akun(): void
    {
        $admin = $this->admin();
        $res = $this->actingAs($admin)->post(route('admin.members.store'), [
            'no_anggota' => 'KP-0001', 'nama' => 'Budi', 'blok' => 'B', 'no_rumah' => '12', 'no_hp' => '0812',
            'tanggal_masuk' => today()->toDateString(), 'bayar_pokok' => 1, 'buat_akun' => 1,
        ]);
        $member = Member::firstWhere('no_anggota', 'KP-0001');
        $res->assertRedirect(route('admin.members.show', $member))->assertSessionHas('akun_baru');
        $this->assertSame(100000, $member->saldoSimpanan()['pokok']);
        $this->assertSame('kp-0001', $member->user->username);
        $this->assertSame('anggota', $member->user->role);

        $pwd = session('akun_baru')['password'];
        auth()->logout();
        $this->post('/login', ['username' => 'KP-0001', 'password' => $pwd])->assertRedirect(route('home'));
    }

    public function test_aturan_penarikan_simpanan(): void
    {
        $admin = $this->admin();
        $m = $this->member();
        Saving::create(['member_id' => $m->id, 'jenis' => 'pokok', 'tipe' => 'setor', 'jumlah' => 100000, 'tanggal' => today()]);
        Saving::create(['member_id' => $m->id, 'jenis' => 'sukarela', 'tipe' => 'setor', 'jumlah' => 300000, 'tanggal' => today()]);

        // pokok tidak bisa ditarik selama masih aktif
        $this->actingAs($admin)->post(route('admin.savings.store'), ['member_id' => $m->id, 'jenis' => 'pokok', 'tipe' => 'tarik', 'jumlah' => '100.000', 'tanggal' => today()->toDateString()])
            ->assertSessionHasErrors('jenis');
        // sukarela tidak boleh melebihi saldo
        $this->actingAs($admin)->post(route('admin.savings.store'), ['member_id' => $m->id, 'jenis' => 'sukarela', 'tipe' => 'tarik', 'jumlah' => '400.000', 'tanggal' => today()->toDateString()])
            ->assertSessionHasErrors('jumlah');
        $this->actingAs($admin)->post(route('admin.savings.store'), ['member_id' => $m->id, 'jenis' => 'sukarela', 'tipe' => 'tarik', 'jumlah' => 'Rp 250.000', 'tanggal' => today()->toDateString()])
            ->assertSessionHasNoErrors();
        $this->assertSame(50000, $m->saldoSimpanan()['sukarela']);

        // setelah keluar, pokok boleh ditarik
        $this->actingAs($admin)->post(route('admin.members.keluar', $m))->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.savings.store'), ['member_id' => $m->id, 'jenis' => 'pokok', 'tipe' => 'tarik', 'jumlah' => '100000', 'tanggal' => today()->toDateString()])
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $m->saldoSimpanan()['pokok']);
    }

    public function test_setor_wajib_massal_tidak_ganda(): void
    {
        $admin = $this->admin();
        $a = $this->member();
        $b = $this->member();
        $periode = today()->format('Y-m');
        $payload = ['periode' => $periode, 'tanggal' => today()->toDateString(), 'jumlah' => '50.000', 'member_ids' => [$a->id, $b->id]];
        $this->actingAs($admin)->post(route('admin.savings.massal.store'), $payload)->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.savings.massal.store'), $payload);
        $this->assertSame(2, Saving::where('jenis', 'wajib')->where('periode', $periode)->count());
        $this->assertSame(50000, $a->saldoSimpanan()['wajib']);
    }

    public function test_jadwal_angsuran_flat(): void
    {
        $rows = app(LoanService::class)->jadwal(1000000, 1.5, 3, '2026-01-31');
        $this->assertCount(3, $rows);
        $this->assertSame([333333, 333333, 333334], array_column($rows, 'pokok'));
        $this->assertSame(1000000, array_sum(array_column($rows, 'pokok')));
        $this->assertSame([15000, 15000, 15000], array_column($rows, 'bunga'));
        $this->assertSame(['2026-02-28', '2026-03-31', '2026-04-30'], array_column($rows, 'jatuh_tempo'));
    }

    public function test_alur_pinjaman_lengkap_dan_kas(): void
    {
        $admin = $this->admin();
        $m = $this->member();
        Saving::create(['member_id' => $m->id, 'jenis' => 'pokok', 'tipe' => 'setor', 'jumlah' => 5000000, 'tanggal' => today()->subMonths(4)]);

        $this->actingAs($admin)->post(route('admin.loans.store'), [
            'member_id' => $m->id, 'pokok' => '1.200.000', 'bunga_persen' => 2, 'tenor' => 3, 'biaya_admin' => '',
            'tujuan' => 'Modal warung', 'tanggal_pengajuan' => today()->subMonths(3)->toDateString(),
        ])->assertSessionHasNoErrors();
        $loan = Loan::first();
        $this->assertSame('pengajuan', $loan->status);
        $this->assertSame(12000, $loan->biaya_admin); // 1% otomatis

        $this->actingAs($admin)->post(route('admin.loans.approve', $loan), ['tanggal_cair' => today()->subMonths(3)->toDateString()])->assertSessionHas('success');
        $loan->refresh();
        $this->assertSame('aktif', $loan->status);
        $this->assertMatchesRegularExpression('/^PJ-\d{6}-001$/', $loan->no_pinjaman);
        $this->assertSame(3, $loan->installments()->count());

        $this->actingAs($admin)->post(route('admin.loans.pay', $loan), ['jumlah_angsuran' => 1, 'tanggal' => today()->toDateString(), 'denda' => '5.000'])
            ->assertSessionHas('bukti_angsuran');
        $this->actingAs($admin)->post(route('admin.loans.pay', $loan), ['jumlah_angsuran' => 2, 'tanggal' => today()->toDateString(), 'denda' => '0']);
        $loan->refresh();
        $this->assertSame('lunas', $loan->status);

        // Batal bayar angsuran terakhir mengembalikan status ke aktif
        $last = Installment::where('loan_id', $loan->id)->where('angsuran_ke', 3)->first();
        $this->actingAs($admin)->post(route('admin.installments.cancel', $last))->assertSessionHas('success');
        $this->assertSame('aktif', $loan->fresh()->status);
        // tidak boleh batalkan selain yang terakhir dibayar
        $first = Installment::where('loan_id', $loan->id)->where('angsuran_ke', 1)->first();
        $this->actingAs($admin)->post(route('admin.installments.cancel', $first))->assertSessionHas('error');

        // Kas = simpanan 5.000.000 - cair 1.200.000 + admin 12.000 + angsuran 1&2 (400.000+24.000)*2 + denda 5.000
        $expected = 5000000 - 1200000 + 12000 + 2 * (400000 + 24000) + 5000;
        $this->assertSame($expected, app(FinanceService::class)->saldoKas(today()->toDateString()));
        $this->assertSame(400000, app(FinanceService::class)->piutang());
    }

    public function test_anggota_mengajukan_pinjaman_via_portal(): void
    {
        $m = $this->member();
        $u = User::create(['name' => $m->nama, 'username' => 'kp-0001', 'role' => 'anggota', 'password' => 'password123']);
        $m->update(['user_id' => $u->id]);

        $this->actingAs($u)->post(route('anggota.pinjaman.store'), ['pokok' => '1.000.000', 'tenor' => 5, 'tujuan' => 'Sekolah'])->assertSessionHasErrors('setuju');
        $this->actingAs($u)->post(route('anggota.pinjaman.store'), ['pokok' => '1.000.000', 'tenor' => 5, 'tujuan' => 'Sekolah', 'setuju' => 1])->assertRedirect();
        $this->assertSame('pengajuan', Loan::first()->status);
        // pengajuan kedua ditolak selama masih ada yang menunggu
        $this->actingAs($u)->post(route('anggota.pinjaman.store'), ['pokok' => '500.000', 'tenor' => 5, 'tujuan' => 'Lain', 'setuju' => 1])->assertSessionHas('error');
        $this->assertSame(1, Loan::count());
        // melebihi plafon
        Loan::query()->delete();
        $this->actingAs($u)->post(route('anggota.pinjaman.store'), ['pokok' => '50.000.000', 'tenor' => 5, 'tujuan' => 'X', 'setuju' => 1])->assertSessionHasErrors('pokok');
    }

    public function test_perhitungan_dan_finalisasi_shu(): void
    {
        $admin = $this->admin();
        $tahun = (int) today()->format('Y') - 1;
        $a = $this->member();
        $b = $this->member();
        Saving::create(['member_id' => $a->id, 'jenis' => 'pokok', 'tipe' => 'setor', 'jumlah' => 3000000, 'tanggal' => "{$tahun}-01-10"]);
        Saving::create(['member_id' => $b->id, 'jenis' => 'pokok', 'tipe' => 'setor', 'jumlah' => 1000000, 'tanggal' => "{$tahun}-01-10"]);

        // Pinjaman b: bunga 20.000/bln x 5 bln dibayar = 100.000; admin 10.000
        $loan = $b->loans()->create(['pokok' => 1000000, 'bunga_persen' => 2, 'tenor' => 5, 'biaya_admin' => 10000, 'status' => 'pengajuan', 'tanggal_pengajuan' => "{$tahun}-02-01"]);
        app(LoanService::class)->setujui($loan, "{$tahun}-02-01", $admin->id);
        app(LoanService::class)->bayar($loan->fresh(), 5, "{$tahun}-07-01", 0, $admin->id);
        CashEntry::create(['tipe' => 'keluar', 'kategori' => 'biaya_operasional', 'jumlah' => 10000, 'tanggal' => "{$tahun}-03-01", 'keterangan' => 'ATK']);

        $this->actingAs($admin)->post(route('admin.shu.store'), ['tahun' => $tahun, 'jasa_modal' => 40, 'jasa_usaha' => 40, 'cadangan' => 10, 'lainnya' => 5])
            ->assertSessionHas('error'); // total 95%
        $this->actingAs($admin)->post(route('admin.shu.store'), ['tahun' => $tahun, 'jasa_modal' => 40, 'jasa_usaha' => 40, 'cadangan' => 10, 'lainnya' => 10]);

        $p = ShuPeriod::firstWhere('tahun', $tahun);
        $this->assertSame(110000, (int) $p->pendapatan);   // bunga 100.000 + admin 10.000
        $this->assertSame(100000, (int) $p->shu_bersih);   // - biaya 10.000
        $alloc = $p->allocations->keyBy('member_id');
        $this->assertSame(30000, (int) $alloc[$a->id]->jasa_modal); // 40.000 x 3/4
        $this->assertSame(10000, (int) $alloc[$b->id]->jasa_modal); // 40.000 x 1/4
        $this->assertSame(0, (int) $alloc[$a->id]->jasa_usaha);
        $this->assertSame(40000, (int) $alloc[$b->id]->jasa_usaha);

        $kasSebelum = app(FinanceService::class)->saldoKas(today()->toDateString());
        $this->actingAs($admin)->post(route('admin.shu.finalize', $p), ['metode' => 'sukarela'])->assertSessionHas('success');
        $this->assertSame('final', $p->fresh()->status);
        $this->assertSame(50000, $b->saldoSimpanan()['sukarela']);
        // Dibagikan ke simpanan sukarela: kas tidak berubah (keluar SHU, masuk sukarela)
        $this->assertSame($kasSebelum, app(FinanceService::class)->saldoKas(today()->toDateString()));
        // Tidak bisa dihitung ulang setelah final
        $this->actingAs($admin)->post(route('admin.shu.store'), ['tahun' => $tahun, 'jasa_modal' => 40, 'jasa_usaha' => 40, 'cadangan' => 10, 'lainnya' => 10])->assertSessionHas('error');
    }

    public function test_pengaturan_dan_command_install(): void
    {
        $this->artisan('koperasi:install', ['--password' => 'short'])->assertSuccessful();
        $this->assertSame(0, User::count());
        $this->artisan('koperasi:install', ['--username' => 'Ketua', '--password' => 'rahasia123'])->assertSuccessful();
        $this->assertTrue(User::where('username', 'ketua')->where('role', 'admin')->exists());
        $this->artisan('koperasi:install', ['--password' => 'rahasia123'])->assertSuccessful();
        $this->assertSame(1, User::count());

        $admin = User::first();
        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'nama_koperasi' => 'KSP Pemuka', 'simpanan_pokok' => '150.000', 'simpanan_wajib' => '25.000', 'bunga_pinjaman' => 1,
            'biaya_admin_persen' => 0.5, 'maks_tenor' => 12, 'maks_pinjaman' => '5.000.000',
            'shu_jasa_modal' => 30, 'shu_jasa_usaha' => 30, 'shu_cadangan' => 20, 'shu_lainnya' => 20,
        ])->assertSessionHas('success');
        $this->assertSame('150000', (string) \App\Models\Setting::get('simpanan_pokok'));
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('KSP Pemuka');
    }

    public function test_link_whatsapp(): void
    {
        $this->assertSame('https://wa.me/6281234?text=Halo%20Pak', wa_link('0812-34', 'Halo Pak'));
        $this->assertSame('6281234', \App\Support\WhatsApp::normalisasi('+62 812 34'));
        $this->assertNull(wa_link('', 'x'));
        $this->assertSame('Rp 1.500.000', rp(1500000));
    }
}
