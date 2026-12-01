<?php

namespace Tests\Feature;

use App\Models\KasAccount;
use App\Models\Member;
use App\Models\Registration;
use App\Models\Saving;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $over = []): array
    {
        return $over + [
            'nama' => 'Siti Aminah', 'nik' => '3201234567890001', 'blok' => 'c', 'no_rumah' => '7',
            'no_hp' => '+62 812-3456-7890', 'alamat' => 'Jl. Melati', 'setuju' => '1',
        ];
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
    }

    private function kirim(array $over = []): Registration
    {
        $this->post('/daftar', $this->form($over))->assertRedirect(route('daftar.selesai'));

        return Registration::latest('id')->firstOrFail();
    }

    public function test_tamu_bisa_mengirim_pendaftaran_dan_melihat_kode(): void
    {
        $this->get('/daftar')->assertOk()->assertSee('Kirim Pendaftaran');

        $r = $this->kirim();
        $this->assertSame('menunggu', $r->status);
        $this->assertSame('081234567890', $r->no_hp);   // dinormalisasi
        $this->assertSame('C', $r->blok);
        $this->assertMatchesRegularExpression('/^DF-[2-9A-Z]{6}$/', $r->kode);

        $this->get(route('daftar.selesai'))->assertOk()->assertSee($r->kode);
        // Halaman selesai hanya tampil sekali (kode dari session)
        $this->get(route('daftar.selesai'))->assertRedirect(route('daftar.create'));
    }

    public function test_validasi_dan_persetujuan_wajib(): void
    {
        $this->post('/daftar', $this->form(['setuju' => null]))->assertSessionHasErrors('setuju');
        $this->post('/daftar', $this->form(['no_hp' => '12345']))->assertSessionHasErrors('no_hp');
        $this->post('/daftar', $this->form(['nik' => '123']))->assertSessionHasErrors('nik');
        $this->post('/daftar', $this->form(['nama' => '']))->assertSessionHasErrors('nama');
        $this->assertSame(0, Registration::count());
    }

    public function test_honeypot_menolak_bot_secara_diam_diam(): void
    {
        $this->post('/daftar', $this->form(['website' => 'http://spam.example']))->assertRedirect(route('daftar.create'));
        $this->assertSame(0, Registration::count());
    }

    public function test_pendaftaran_ganda_tidak_dibocorkan_tetapi_ditandai_untuk_pengurus(): void
    {
        $pertama = $this->kirim();
        Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Budi', 'no_hp' => '0812-3456-7890', 'tanggal_masuk' => today(), 'status' => 'aktif']);

        // Publik mendapat respons yang sama persis (tidak ada petunjuk bahwa nomor ini sudah anggota / sudah mendaftar)
        $kedua = $this->kirim(['nik' => null]);
        $this->assertSame(2, Registration::count());

        $this->actingAs($this->admin())->get(route('admin.registrations.show', $kedua))->assertOk()
            ->assertSee('Periksa kemungkinan data ganda')->assertSee('KP-0001')
            ->assertSee('Ada pengajuan lain')->assertSee($pertama->kode);
    }

    public function test_pendaftaran_bisa_ditutup_dari_pengaturan(): void
    {
        Setting::put(['pendaftaran_online' => 0]);
        $this->get('/daftar')->assertOk()->assertSee('sedang ditutup')->assertDontSee('Kirim Pendaftaran');
        $this->post('/daftar', $this->form())->assertForbidden();
        $this->get('/')->assertDontSee('Daftar Jadi Anggota');
    }

    public function test_cek_status_butuh_kode_dan_no_hp_yang_cocok(): void
    {
        $r = $this->kirim();
        $this->get(route('daftar.status', ['kode' => $r->kode, 'no_hp' => '081234567890']))->assertOk()->assertSee('Menunggu')->assertSee('Siti Aminah');
        $this->get(route('daftar.status', ['kode' => strtolower($r->kode), 'no_hp' => '6281234567890']))->assertOk()->assertSee('Siti Aminah');
        $this->get(route('daftar.status', ['kode' => $r->kode, 'no_hp' => '089999999999']))->assertOk()->assertSee('tidak ditemukan')->assertDontSee('Siti Aminah');
    }

    public function test_pengurus_menerima_pendaftaran_menjadi_anggota(): void
    {
        $r = $this->kirim();
        $admin = $this->admin();
        $bank = KasAccount::create(['nama' => 'BRI', 'jenis' => 'bank', 'aktif' => true]);

        $this->actingAs($admin)->get('/admin/pendaftaran')->assertOk()->assertSee($r->kode);
        $this->actingAs($admin)->get(route('admin.registrations.show', $r))->assertOk()->assertSee('Terima sebagai Anggota');

        $res = $this->actingAs($admin)->post(route('admin.registrations.approve', $r), [
            'no_anggota' => 'KP-0100', 'tanggal_masuk' => today()->toDateString(),
            'bayar_pokok' => '1', 'buat_akun' => '1', 'kas_account_id' => $bank->id,
        ]);

        $m = Member::where('no_anggota', 'KP-0100')->firstOrFail();
        $res->assertRedirect(route('admin.members.show', $m))->assertSessionHas('akun_baru');
        $this->assertSame('Siti Aminah', $m->nama);
        $this->assertSame('aktif', $m->status);
        $this->assertSame('081234567890', $m->user->username);
        $pokok = Saving::where('member_id', $m->id)->sole();
        $this->assertSame(['pokok', 'setor', 100000, $bank->id], [$pokok->jenis, $pokok->tipe, (int) $pokok->jumlah, (int) $pokok->kas_account_id]);

        $r->refresh();
        $this->assertSame(['diterima', $m->id, $admin->id], [$r->status, $r->member_id, $r->diproses_oleh]);

        // Tidak bisa diproses dua kali
        $this->actingAs($admin)->post(route('admin.registrations.approve', $r), ['no_anggota' => 'KP-0101', 'tanggal_masuk' => today()->toDateString()])
            ->assertSessionHas('error');
        $this->assertSame(1, Member::count());

        // Status publik ikut berubah
        $this->get(route('daftar.status', ['kode' => $r->kode, 'no_hp' => $r->no_hp]))->assertSee('Diterima')->assertSee('KP-0100');
    }

    public function test_terima_tanpa_akun_dan_tanpa_setoran(): void
    {
        $r = $this->kirim();
        $this->actingAs($this->admin())->post(route('admin.registrations.approve', $r), [
            'no_anggota' => 'KP-0200', 'tanggal_masuk' => today()->toDateString(),
        ])->assertSessionMissing('akun_baru');
        $m = Member::where('no_anggota', 'KP-0200')->firstOrFail();
        $this->assertNull($m->user_id);
        $this->assertSame(0, Saving::count());
    }

    public function test_pengurus_menolak_dengan_alasan(): void
    {
        $r = $this->kirim();
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.registrations.reject', $r), ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->actingAs($admin)->post(route('admin.registrations.reject', $r), ['alasan' => 'Bukan warga perumahan'])
            ->assertRedirect(route('admin.registrations.show', $r));
        $this->assertSame('ditolak', $r->fresh()->status);
        $this->assertSame(0, Member::count());

        $this->get(route('daftar.status', ['kode' => $r->kode, 'no_hp' => $r->no_hp]))->assertSee('Bukan warga perumahan');
        // Setelah ditolak boleh mendaftar lagi
        $this->kirim();
        $this->assertSame(2, Registration::count());
    }

    public function test_anggota_tidak_bisa_membuka_halaman_pengurus(): void
    {
        $r = $this->kirim();
        $u = User::create(['name' => 'Warga', 'username' => '081200000000', 'role' => 'anggota', 'password' => '123456']);
        $this->actingAs($u)->get('/admin/pendaftaran')->assertForbidden();
        $this->actingAs($u)->post(route('admin.registrations.approve', $r), ['no_anggota' => 'KP-9', 'tanggal_masuk' => today()->toDateString()])->assertForbidden();
    }
}
