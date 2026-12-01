<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SignatureTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private function settings(array $extra = []): array
    {
        return $extra + [
            'nama_koperasi' => 'KSP Pemuka', 'simpanan_pokok' => '100.000', 'simpanan_wajib' => '50.000', 'bunga_pinjaman' => 1.5,
            'biaya_admin_persen' => 1, 'maks_tenor' => 24, 'maks_pinjaman' => '10.000.000',
            'shu_jasa_modal' => 25, 'shu_jasa_usaha' => 25, 'shu_cadangan' => 30, 'shu_lainnya' => 20,
        ];
    }

    public function test_tanda_tangan_gambar_kanvas_unggah_dan_hapus(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $m = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Andi', 'tanggal_masuk' => '2025-01-01', 'status' => 'aktif']);
        $kartu = fn () => $this->actingAs($admin)->get(route('admin.cards.print', ['ids' => [$m->id]]));

        // tanpa ttd & nama: layout QR biasa
        $kartu()->assertDontSee('class="k-ttd"', false);
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('ttd-pad', false);

        // dari kanvas (data URI PNG) + nama & jabatan
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings([
            'nama_ketua' => 'H. Ahmad Fauzi', 'jabatan_ttd' => 'Ketua Koperasi', 'ttd_gambar' => 'data:image/png;base64,'.self::PNG,
        ]))->assertSessionHasNoErrors();
        $this->assertSame('data:image/png;base64,'.self::PNG, ttd_url());
        $kartu()->assertSee('class="k-ttd"', false)->assertSee('H. Ahmad Fauzi')->assertSee('Ketua Koperasi,');

        // data URI palsu / bukan PNG ditolak, ttd lama tetap
        foreach (['data:image/png;base64,'.base64_encode('<script>alert(1)</script>'), 'data:image/svg+xml;base64,PHN2Zz4=', 'javascript:alert(1)'] as $bad) {
            $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings(['ttd_gambar' => $bad]))->assertSessionHasErrors('ttd');
        }
        $this->assertNotNull(ttd_url());

        // unggah file JPG/PNG
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings([
            'nama_ketua' => 'H. Ahmad Fauzi', 'ttd' => UploadedFile::fake()->createWithContent('ttd.png', base64_decode(self::PNG)),
        ]))->assertSessionHasNoErrors();
        $this->assertStringStartsWith('data:image/png;base64,', ttd_url());

        // jabatan kosong -> default "Ketua"
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings(['nama_ketua' => 'Budi', 'jabatan_ttd' => '']));
        $kartu()->assertSee('Ketua,')->assertSee('Budi');

        // hapus ttd & nama -> kembali ke layout semula
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings(['hapus_ttd' => 1, 'nama_ketua' => '']));
        $this->assertNull(ttd_url());
        $kartu()->assertDontSee('class="k-ttd"', false);
    }
}
