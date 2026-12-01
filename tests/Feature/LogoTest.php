<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class LogoTest extends TestCase
{
    use RefreshDatabase;

    private function settings(array $extra = []): array
    {
        return $extra + [
            'nama_koperasi' => 'KSP Pemuka', 'simpanan_pokok' => '100.000', 'simpanan_wajib' => '50.000', 'bunga_pinjaman' => 1.5,
            'biaya_admin_persen' => 1, 'maks_tenor' => 24, 'maks_pinjaman' => '10.000.000',
            'shu_jasa_modal' => 25, 'shu_jasa_usaha' => 25, 'shu_cadangan' => 30, 'shu_lainnya' => 20,
        ];
    }

    private function png(int $padBytes = 0): UploadedFile
    {
        // PNG 1x1 valid; opsional diberi chunk tambahan agar ukurannya besar
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        if ($padBytes) {
            $data = str_repeat('a', $padBytes);
            $chunk = pack('N', strlen($data)).'tEXt'.$data.pack('N', crc32('tEXt'.$data));
            $png = substr($png, 0, -12).$chunk.substr($png, -12);
        }

        return UploadedFile::fake()->createWithContent('logo.png', $png);
    }

    public function test_upload_tampil_dan_hapus_logo(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $m = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Andi', 'tanggal_masuk' => '2025-01-01', 'status' => 'aktif']);

        // belum ada logo: monogram inisial koperasi ("Koperasi ... Pemuka" -> KP)
        $this->actingAs($admin)->get(route('admin.cards.print', ['ids' => [$m->id]]))->assertSee('k-logo')->assertSee('>KP<', false)->assertDontSee('data:image/png');

        // logo besar (~400 KB) tersimpan utuh (kolom LONGTEXT)
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings(['logo' => $this->png(400 * 1024)]))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertStringStartsWith('data:image/png;base64,', (string) Setting::get('logo'));
        $this->assertGreaterThan(400 * 1024, strlen((string) Setting::query()->find('logo')->value));

        $this->actingAs($admin)->get(route('admin.cards.print', ['ids' => [$m->id]]))->assertSee('k-logo has-img', false);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('logo has-img', false);
        auth()->logout();
        $this->get('/login')->assertSee('logo has-img', false);

        // simpan pengaturan tanpa file: logo tetap
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings());
        $this->assertNotNull(logo_url());

        // hapus logo
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings(['hapus_logo' => 1]));
        $this->assertNull(logo_url());
    }

    public function test_file_bukan_gambar_ditolak(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings(['logo' => UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;')]))
            ->assertSessionHasErrors('logo');
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings(['logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')]))
            ->assertSessionHasErrors('logo');
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->settings(['logo' => $this->png(600 * 1024)]))
            ->assertSessionHasErrors('logo');
        $this->assertNull(logo_url());
    }
}
