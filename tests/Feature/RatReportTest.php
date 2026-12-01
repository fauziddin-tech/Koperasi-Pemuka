<?php

namespace Tests\Feature;

use App\Models\CashEntry;
use App\Models\Member;
use App\Models\Saving;
use App\Models\User;
use App\Services\LoanService;
use App\Services\RatService;
use App\Services\ShuService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatReportTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $nama, string $masuk, ?string $keluar = null, string $blok = 'A'): Member
    {
        return Member::create([
            'no_anggota' => Member::nomorBerikutnya(), 'nama' => $nama, 'blok' => $blok, 'tanggal_masuk' => $masuk,
            'tanggal_keluar' => $keluar, 'status' => $keluar ? 'keluar' : 'aktif',
        ]);
    }

    public function test_laporan_rat_dua_tahun_seimbang_dan_konsisten(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $t = (int) today()->format('Y') - 1;   // tahun buku yang dilaporkan
        $l = $t - 1;                           // tahun sebelumnya
        $loans = app(LoanService::class);

        $a = $this->member('Andi', "{$l}-03-01");
        $b = $this->member('Budi', "{$t}-02-01", null, 'B');
        $c = $this->member('Citra', "{$l}-05-01", "{$t}-08-15");

        Saving::create(['member_id' => $a->id, 'jenis' => 'pokok', 'tipe' => 'setor', 'jumlah' => 2000000, 'tanggal' => "{$l}-03-01"]);
        Saving::create(['member_id' => $c->id, 'jenis' => 'sukarela', 'tipe' => 'setor', 'jumlah' => 500000, 'tanggal' => "{$l}-05-01"]);
        Saving::create(['member_id' => $b->id, 'jenis' => 'wajib', 'tipe' => 'setor', 'jumlah' => 300000, 'tanggal' => "{$t}-02-01"]);
        Saving::create(['member_id' => $c->id, 'jenis' => 'sukarela', 'tipe' => 'tarik', 'jumlah' => 500000, 'tanggal' => "{$t}-08-15"]);
        CashEntry::create(['tipe' => 'masuk', 'kategori' => 'modal', 'jumlah' => 1000000, 'tanggal' => "{$l}-01-10", 'keterangan' => 'Hibah RW']);
        CashEntry::create(['tipe' => 'keluar', 'kategori' => 'biaya_operasional', 'jumlah' => 50000, 'tanggal' => "{$t}-04-01", 'keterangan' => 'ATK']);

        // Pinjaman tahun lalu: 1.200.000, 2%/bln, 12 bln; 4 angsuran dibayar di tahun lalu, sisanya menunggak
        $p1 = $a->loans()->create(['pokok' => 1200000, 'bunga_persen' => 2, 'tenor' => 12, 'biaya_admin' => 12000, 'status' => 'pengajuan', 'tanggal_pengajuan' => "{$l}-09-01"]);
        $loans->setujui($p1, "{$l}-09-01", $admin->id);
        $loans->bayar($p1->fresh(), 3, "{$l}-12-01", 0, $admin->id);
        $loans->bayar($p1->fresh(), 1, "{$t}-01-05", 10000, $admin->id);

        // SHU tahun lalu difinalkan (ke simpanan sukarela) di tahun ini
        $this->travelTo("{$t}-01-20");
        $periodLalu = app(ShuService::class)->hitung($l, ['jasa_modal' => 40, 'jasa_usaha' => 40, 'cadangan' => 10, 'lainnya' => 10], $admin->id);
        $this->actingAs($admin)->post(route('admin.shu.finalize', $periodLalu), ['metode' => 'sukarela']);
        $this->travelBack();

        $rat = app(RatService::class)->build($t);

        // Neraca selalu seimbang, untuk tahun ini maupun tahun lalu
        foreach (['ini', 'lalu'] as $k) {
            $this->assertSame($rat['neraca'][$k]['total_aktiva'], $rat['neraca'][$k]['total_pasiva'], "neraca {$k} tidak seimbang");
        }
        // Piutang 31/12 tahun lalu = 1.200.000 - 3 x 100.000 (angsuran ke-4 dibayar tahun berikutnya)
        $this->assertSame(900000, $rat['neraca']['lalu']['piutang']);
        $this->assertSame(800000, $rat['neraca']['ini']['piutang']);

        // Hasil usaha
        $this->assertSame(3 * 24000 + 12000, $rat['hasil_usaha']['lalu']['pendapatan']);
        $this->assertSame(24000 + 10000, $rat['hasil_usaha']['ini']['pendapatan']);
        $this->assertSame(34000 - 50000, $rat['hasil_usaha']['ini']['shu']);

        // Keanggotaan
        $this->assertSame(['awal' => 2, 'masuk' => 1, 'keluar' => 1, 'akhir' => 2], array_intersect_key($rat['anggota'], array_flip(['awal', 'masuk', 'keluar', 'akhir'])));
        $this->assertSame(['A' => 1, 'B' => 1], $rat['anggota']['per_blok']);

        // Kolektibilitas per 31/12: angsuran ke-5 jatuh tempo 1 Feb -> terlambat > 300 hari = macet
        $this->assertSame(1, $rat['kolektibilitas']['macet']['jumlah']);
        $this->assertSame(800000, $rat['kolektibilitas']['macet']['sisa']);

        // Simpanan: saldo awal + setor - tarik = saldo akhir, dan SHU yang dibagikan masuk sukarela
        foreach ($rat['simpanan'] as $s) {
            $this->assertSame($s['awal'] + $s['setor'] - $s['tarik'], $s['akhir']);
        }
        $this->assertSame(array_sum($rat['neraca']['ini']['simpanan']), collect($rat['simpanan'])->sum('akhir'));
        $this->assertSame($rat['arus_kas']['saldo_akhir'], $rat['neraca']['ini']['kas']);

        // Angka tahun lalu tidak berubah oleh transaksi baru di tahun berikutnya
        $before = app(RatService::class)->build($l)['neraca']['ini'];
        Saving::create(['member_id' => $b->id, 'jenis' => 'wajib', 'tipe' => 'setor', 'jumlah' => 50000, 'tanggal' => today()]);
        $this->assertSame($before, app(RatService::class)->build($l)['neraca']['ini']);
    }

    public function test_halaman_laporan_rat_tampil(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = User::where('username', 'admin')->first();
        $tahun = (int) today()->format('Y');

        $this->actingAs($admin)->get(route('admin.reports.rat', ['tahun' => $tahun]))
            ->assertOk()->assertSee('LAPORAN PERTANGGUNGJAWABAN PENGURUS')->assertSee('TAHUN BUKU '.$tahun)
            ->assertSee('Neraca per 31 Desember')->assertSee('Kolektibilitas')->assertDontSee('Neraca tidak seimbang');
        $this->actingAs($admin)->get(route('admin.reports.rat'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reports.rat', ['tahun' => 1900]))->assertOk();

        $anggota = User::where('username', '081234567801')->first();
        $this->actingAs($anggota)->get(route('admin.reports.rat'))->assertForbidden();
    }
}
