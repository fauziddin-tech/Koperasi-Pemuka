<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_melihat_halaman_depan_dengan_data_pengaturan(): void
    {
        Setting::put([
            'nama_koperasi' => 'Koperasi Maju Bersama',
            'simpanan_pokok' => 150000,
            'simpanan_wajib' => 25000,
            'no_wa_koperasi' => '081299998888',
        ]);
        Member::create([
            'no_anggota' => Member::nomorBerikutnya(), 'nama' => 'Budi', 'blok' => 'A', 'no_rumah' => '1',
            'no_hp' => '081234567890', 'tanggal_masuk' => today(), 'status' => 'aktif',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('Koperasi Maju Bersama')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 25.000')
            ->assertSee('anggota aktif')
            ->assertSee('wa.me/6281299998888', false)
            ->assertSee(route('login'), false);
    }

    public function test_tombol_wa_disembunyikan_jika_nomor_kosong(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Hubungi Pengurus via WhatsApp');
    }

    public function test_pengguna_login_diarahkan_ke_berandanya(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));

        $anggota = User::create(['name' => 'Warga', 'username' => '081200000000', 'role' => 'anggota', 'password' => '123456']);
        $this->actingAs($anggota)->get('/')->assertRedirect(route('anggota.dashboard'));
    }
}
