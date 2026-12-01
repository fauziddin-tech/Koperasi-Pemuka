<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Member;
use App\Models\Saving;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\RatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetTest extends TestCase
{
    use RefreshDatabase;

    private function asset(array $attr): Asset
    {
        return Asset::create($attr + [
            'kode' => Asset::kodeBerikutnya(), 'nama' => 'Barang', 'kategori' => 'peralatan', 'jumlah' => 1, 'satuan' => 'unit',
            'sumber' => 'beli', 'umur_bulan' => 48, 'nilai_residu' => 0, 'kondisi' => 'baik', 'status' => 'aktif',
        ]);
    }

    public function test_penyusutan_garis_lurus(): void
    {
        $a = $this->asset(['harga_perolehan' => 4800000, 'tanggal_perolehan' => '2024-01-15']);
        $this->assertSame(0, $a->akumulasiPada('2024-01-30'));         // akhir bulan pertama belum lewat
        $this->assertSame(100000, $a->akumulasiPada('2024-01-31'));    // mulai bulan perolehan: 4.800.000 / 48
        $this->assertSame(100000, $a->akumulasiPada('2024-02-15'));
        $this->assertSame(1200000, $a->akumulasiPada('2024-12-31'));   // Januari–Desember = 12 bulan
        $this->assertSame(1200000, $a->penyusutanAntara('2025-01-01', '2025-12-31'));
        $this->assertSame(4800000, $a->akumulasiPada('2035-01-01'));   // tidak melebihi harga
        $this->assertSame(0, $a->nilaiBukuPada('2035-01-01'));

        $tanah = $this->asset(['kategori' => 'tanah', 'umur_bulan' => 0, 'harga_perolehan' => 50000000, 'tanggal_perolehan' => '2024-01-01']);
        $this->assertSame(50000000, $tanah->nilaiBukuPada('2030-12-31'));

        $residu = $this->asset(['harga_perolehan' => 1000000, 'nilai_residu' => 400000, 'umur_bulan' => 12, 'tanggal_perolehan' => '2024-01-01']);
        $this->assertSame(400000, $residu->nilaiBukuPada('2026-01-01'));
    }

    public function test_inventaris_terintegrasi_kas_shu_dan_neraca_seimbang(): void
    {
        $t = (int) today()->format('Y') - 1;
        $l = $t - 1;
        $m = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Andi', 'tanggal_masuk' => "{$l}-01-01", 'status' => 'aktif']);
        Saving::create(['member_id' => $m->id, 'jenis' => 'pokok', 'tipe' => 'setor', 'jumlah' => 10000000, 'tanggal' => "{$l}-01-02"]);
        $finance = app(FinanceService::class);

        // Dibeli dengan kas: 2.400.000, 4 tahun -> 50.000/bln
        $beli = $this->asset(['nama' => 'Laptop', 'kategori' => 'elektronik', 'harga_perolehan' => 2400000, 'tanggal_perolehan' => "{$l}-07-01"]);
        // Hibah barang 1.200.000 (tidak lewat kas), 2 tahun -> 50.000/bln
        $hibah = $this->asset(['nama' => 'Tenda', 'sumber' => 'hibah', 'harga_perolehan' => 1200000, 'umur_bulan' => 24, 'tanggal_perolehan' => "{$l}-07-01"]);
        // Aset awal (sudah ada sebelum aplikasi): lemari 600.000, 4 tahun
        $awal = $this->asset(['nama' => 'Lemari', 'sumber' => 'awal', 'harga_perolehan' => 600000, 'tanggal_perolehan' => "{$l}-01-01"]);

        $this->assertSame(10000000 - 2400000, $finance->saldoKas("{$l}-12-31"));

        // Tahun lalu: laptop Jul–Des 6 bln (300.000) + tenda 6 bln (300.000) + lemari 12 bln (150.000)
        $ruLalu = $finance->rekap("{$l}-01-01", "{$l}-12-31");
        $this->assertSame(300000 + 300000 + 150000, $ruLalu['aset']['penyusutan']);
        $this->assertSame(-$ruLalu['biaya'], $ruLalu['pendapatan'] - $ruLalu['biaya']);

        // Tahun ini: laptop dijual 1 Juli seharga 2.000.000 (nilai buku 2.400.000 - 12 bln x 50.000 = 1.800.000 -> laba 200.000)
        $beli->update(['status' => 'dilepas', 'tanggal_dilepas' => "{$t}-07-01", 'cara_dilepas' => 'dijual', 'nilai_jual' => 2000000]);
        $this->assertSame(200000, $beli->fresh()->labaPelepasan());
        // Tenda rusak 1 April tanpa nilai (nilai buku 1.200.000 - 9 x 50.000 = 750.000 -> rugi 750.000)
        $hibah->update(['status' => 'dilepas', 'tanggal_dilepas' => "{$t}-04-01", 'cara_dilepas' => 'rusak', 'nilai_jual' => 0]);
        $this->assertSame(-750000, $hibah->fresh()->labaPelepasan());

        $ru = $finance->rekap("{$t}-01-01", "{$t}-12-31");
        $this->assertSame(2000000, $ru['aset']['penjualan']);
        $this->assertSame(200000, $ru['aset']['laba']);
        $this->assertSame(750000, $ru['aset']['rugi']);
        $this->assertSame(300000 + 150000 + 150000, $ru['aset']['penyusutan']); // laptop 6 bln, tenda 3 bln, lemari 12 bln
        $this->assertSame(10000000 - 2400000 + 2000000, $finance->saldoKas("{$t}-12-31"));

        // Neraca seimbang di kedua tahun dan inventaris tercermin di aktiva
        $rat = app(RatService::class)->build($t);
        foreach (['ini', 'lalu'] as $k) {
            $this->assertSame($rat['neraca'][$k]['total_aktiva'], $rat['neraca'][$k]['total_pasiva'], "neraca {$k} tidak seimbang");
        }
        $this->assertSame(600000, $rat['neraca']['ini']['aset']['harga']);                 // tinggal lemari
        $this->assertSame(600000 - 24 * 12500, $rat['neraca']['ini']['aset']['nilai_buku']);
        $this->assertSame(2400000 + 1200000 + 600000, $rat['neraca']['lalu']['aset']['harga']);
        $this->assertSame(1800000, $rat['neraca']['ini']['modal_hibah']);                  // hibah + aset awal
        $this->assertSame(200000, $rat['hasil_usaha']['ini']['laba_aset']);
    }

    public function test_halaman_dan_hak_akses_inventaris(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $bendahara = User::create(['name' => 'Bend', 'username' => 'bend', 'role' => 'bendahara', 'password' => 'password123']);

        $this->actingAs($bendahara)->get(route('admin.assets.index'))->assertOk()->assertSee('Belum ada inventaris');
        $this->actingAs($bendahara)->get(route('admin.assets.create'))->assertOk()->assertSee('INV-0001');
        $this->actingAs($bendahara)->post(route('admin.assets.store'), [
            'kode' => 'INV-0001', 'nama' => 'Printer', 'kategori' => 'elektronik', 'jumlah' => 1, 'satuan' => 'unit',
            'tanggal_perolehan' => today()->subMonths(3)->toDateString(), 'harga_perolehan' => '1.800.000', 'sumber' => 'beli',
            'umur_tahun' => 4, 'nilai_residu' => '', 'kondisi' => 'baik', 'lokasi' => 'Pos RW',
        ])->assertSessionHasNoErrors();
        $a = Asset::firstWhere('kode', 'INV-0001');
        $this->assertSame(1800000, $a->harga_perolehan);
        $this->assertSame(48, $a->umur_bulan);

        // residu melebihi harga ditolak; kode ganda ditolak
        $this->actingAs($bendahara)->post(route('admin.assets.store'), [
            'kode' => 'INV-0001', 'nama' => 'X', 'kategori' => 'lainnya', 'jumlah' => 1, 'satuan' => 'unit', 'tanggal_perolehan' => today()->toDateString(),
            'harga_perolehan' => '100.000', 'sumber' => 'beli', 'umur_tahun' => 2, 'nilai_residu' => '200.000', 'kondisi' => 'baik',
        ])->assertSessionHasErrors(['kode', 'nilai_residu']);

        $this->actingAs($bendahara)->get(route('admin.assets.show', $a))->assertOk()->assertSee('Jadwal Penyusutan')->assertSee('37.500');
        $this->actingAs($bendahara)->get(route('admin.assets.edit', $a))->assertOk();
        $this->actingAs($bendahara)->get(route('admin.reports.rat'))->assertOk();
        $this->actingAs($bendahara)->get(route('admin.reports.bulanan', ['bulan' => today()->subMonths(3)->format('Y-m')]))->assertOk()->assertSee('Pembelian inventaris');

        // lepas: dijual
        $this->actingAs($bendahara)->post(route('admin.assets.dispose', $a), ['cara_dilepas' => 'dijual', 'tanggal_dilepas' => today()->toDateString(), 'nilai_jual' => '1.500.000'])
            ->assertSessionHas('success');
        $this->assertSame('dilepas', $a->fresh()->status);
        $this->actingAs($bendahara)->post(route('admin.assets.dispose', $a), ['cara_dilepas' => 'rusak', 'tanggal_dilepas' => today()->toDateString()])
            ->assertSessionHas('error');

        // hapus hanya admin
        $this->actingAs($bendahara)->delete(route('admin.assets.destroy', $a))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.assets.destroy', $a))->assertRedirect(route('admin.assets.index'));
        $this->assertSame(0, Asset::count());

        $anggota = User::create(['name' => 'A', 'username' => 'a', 'role' => 'anggota', 'password' => 'password123']);
        $this->actingAs($anggota)->get(route('admin.assets.index'))->assertForbidden();
    }
}
