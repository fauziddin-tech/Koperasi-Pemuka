<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use App\Support\MemberCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberCardTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $attr = []): Member
    {
        return Member::create($attr + ['no_anggota' => Member::nomorBerikutnya(), 'nama' => 'Warga '.uniqid(), 'blok' => 'A', 'no_rumah' => '1', 'tanggal_masuk' => '2025-01-01', 'status' => 'aktif']);
    }

    public function test_cetak_kartu_terpilih_dan_sesuai_filter(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        $a = $this->member(['nama' => 'Andi Wijaya']);
        $b = $this->member(['nama' => 'Budi Santoso', 'blok' => 'B']);
        $c = $this->member(['nama' => 'Citra Keluar', 'status' => 'keluar']);

        $this->actingAs($admin)->get(route('admin.cards.print', ['ids' => [$a->id]]))
            ->assertOk()->assertSee('Andi Wijaya')->assertDontSee('Budi Santoso')->assertSee('<svg', false)->assertSee('1 kartu');

        // tanpa pilihan: semua anggota aktif sesuai filter
        $this->actingAs($admin)->get(route('admin.cards.print', ['status' => 'aktif']))
            ->assertOk()->assertSee('Andi Wijaya')->assertSee('Budi Santoso')->assertDontSee('Citra Keluar');
        $this->actingAs($admin)->get(route('admin.cards.print', ['status' => 'aktif', 'q' => 'B']))
            ->assertSee('Budi Santoso');

        // kartu anggota keluar diberi cap
        $this->actingAs($admin)->get(route('admin.cards.print', ['ids' => [$c->id]]))->assertSee('TIDAK AKTIF');

        $this->actingAs($admin)->get(route('admin.members.index'))->assertOk()->assertSee('Cetak Kartu');
        $this->actingAs($admin)->get(route('admin.members.show', $a))->assertOk()->assertSee('Cetak Kartu');
    }

    public function test_kartu_digital_di_portal_anggota(): void
    {
        $m = $this->member(['nama' => 'Dewi Lestari']);
        $u = User::create(['name' => $m->nama, 'username' => 'kp-0001', 'role' => 'anggota', 'password' => 'password123']);
        $m->update(['user_id' => $u->id]);

        $this->actingAs($u)->get(route('anggota.kartu'))->assertOk()->assertSee('Dewi Lestari')->assertSee('<svg', false);
        $this->actingAs($u)->get(route('admin.cards.print', ['ids' => [$m->id]]))->assertForbidden();
    }

    public function test_verifikasi_qr_publik(): void
    {
        $m = $this->member(['nama' => 'Eko Prasetyo']);
        $kode = MemberCard::code($m);

        $this->get(route('kartu.verifikasi', $kode))->assertOk()->assertSee('Anggota Aktif')->assertSee('Eko Prasetyo');

        // kode dipalsukan / id diganti -> ditolak
        $this->get('/verifikasi/'.$m->id.'-000000000000')->assertNotFound()->assertSee('tidak dikenali');
        $lain = $this->member();
        $palsu = $lain->id.'-'.explode('-', $kode)[1];
        $this->get('/verifikasi/'.$palsu)->assertNotFound();

        $m->update(['status' => 'keluar', 'tanggal_keluar' => '2026-06-01']);
        $this->get(route('kartu.verifikasi', $kode))->assertOk()->assertSee('Tidak Aktif');
    }
}
