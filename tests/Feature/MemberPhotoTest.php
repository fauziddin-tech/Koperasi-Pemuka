<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use App\Support\MemberCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MemberPhotoTest extends TestCase
{
    use RefreshDatabase;

    private array $files = [];

    protected function tearDown(): void
    {
        foreach (Member::whereNotNull('foto_path')->get() as $m) {
            @unlink($m->fotoFullPath());
        }
        parent::tearDown();
    }

    private function jpeg(int $w = 1200, int $h = 900): UploadedFile
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 30, 120, 80));
        ob_start();
        imagejpeg($im, null, 90);

        return UploadedFile::fake()->createWithContent('wajah.jpg', (string) ob_get_clean());
    }

    private function setupUsers(): array
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $a = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Ahmad Fauzi', 'tanggal_masuk' => '2025-01-01', 'status' => 'aktif']);
        $b = Member::create(['no_anggota' => 'KP-0002', 'nama' => 'Budi', 'tanggal_masuk' => '2025-01-01', 'status' => 'aktif']);
        $ua = User::create(['name' => 'Ahmad', 'username' => 'kp-0001', 'role' => 'anggota', 'password' => 'password123']);
        $a->update(['user_id' => $ua->id]);

        return [$admin, $a, $b, $ua];
    }

    public function test_pengurus_upload_foto_diperkecil_dan_dipotong_3x4(): void
    {
        [$admin, $a] = $this->setupUsers();
        $this->assertSame('AF', $a->inisial());

        $this->actingAs($admin)->post(route('foto.store', $a), ['foto' => $this->jpeg(1600, 1200)])->assertSessionHas('success');
        $a->refresh();
        $this->assertTrue($a->hasFoto());
        [$w, $h] = getimagesize($a->fotoFullPath());
        $this->assertSame([600, 800], [$w, $h]);

        $this->actingAs($admin)->get($a->fotoUrl())->assertOk();
        $this->actingAs($admin)->get(route('admin.cards.print', ['ids' => [$a->id]]))->assertSee($a->fotoUrl(), false);
        $this->actingAs($admin)->get(route('admin.members.show', $a))->assertOk()->assertSee('Foto Anggota');

        // ganti foto: file lama dihapus
        $old = $a->fotoFullPath();
        $this->actingAs($admin)->post(route('foto.store', $a), ['foto' => $this->jpeg(500, 500)]);
        $this->assertFileDoesNotExist($old);

        $this->actingAs($admin)->delete(route('foto.destroy', $a))->assertSessionHas('success');
        $this->assertNull($a->fresh()->foto_path);
        $this->actingAs($admin)->get(route('admin.cards.print', ['ids' => [$a->id]]))->assertSee('AF');
    }

    public function test_hak_akses_foto(): void
    {
        [$admin, $a, $b, $ua] = $this->setupUsers();
        $this->actingAs($admin)->post(route('foto.store', $b), ['foto' => $this->jpeg()]);
        $b->refresh();

        // anggota bisa unggah & lihat fotonya sendiri, tapi tidak milik orang lain
        $this->actingAs($ua)->post(route('foto.store', $a), ['foto' => $this->jpeg()])->assertSessionHas('success');
        $this->actingAs($ua)->get($a->fresh()->fotoUrl())->assertOk();
        $this->actingAs($ua)->get($b->fotoUrl())->assertForbidden();
        $this->actingAs($ua)->post(route('foto.store', $b), ['foto' => $this->jpeg()])->assertForbidden();
        $this->actingAs($ua)->get(route('anggota.kartu'))->assertOk()->assertSee('Foto di Kartu');

        // tamu tidak bisa membuka URL foto langsung, hanya lewat kode QR yang sah
        auth()->logout();
        $this->get(route('foto.show', $b))->assertRedirect('/login');
        $this->get(route('kartu.verifikasi.foto', MemberCard::code($b)))->assertOk();
        $this->get('/verifikasi/'.$b->id.'-000000000000/foto')->assertNotFound();
        $this->get(route('kartu.verifikasi', MemberCard::code($b)))->assertSee('Foto anggota');
    }

    public function test_file_bukan_gambar_ditolak(): void
    {
        [$admin, $a] = $this->setupUsers();
        $this->actingAs($admin)->from(route('admin.members.show', $a))
            ->post(route('foto.store', $a), ['foto' => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;')])
            ->assertSessionHas('error');
        $this->actingAs($admin)->post(route('foto.store', $a), ['foto' => UploadedFile::fake()->createWithContent('x.gif', 'GIF89a')])
            ->assertSessionHasErrors('foto');
        $this->assertNull($a->fresh()->foto_path);
    }
}
