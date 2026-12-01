<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Saving;
use App\Models\User;
use App\Services\MemberImportService;
use App\Support\SpreadsheetReader;
use App\Support\XlsxWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MemberImportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
    }

    private function upload(string $path, string $name): UploadedFile
    {
        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_halaman_impor_dan_template_bisa_dibuka_dan_dibaca_ulang(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.members.import'))->assertOk()->assertSee('Unduh Template');

        $res = $this->actingAs($admin)->get(route('admin.members.import.template'));
        $res->assertOk();
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('content-type'));

        // Template yang dihasilkan bisa dibaca kembali oleh reader
        $tmp = tempnam(sys_get_temp_dir(), 'x');
        XlsxWriter::write($tmp, ['No Anggota', 'Nama', 'No HP'], [['', 'Uji Coba', '081200001111']]);
        $rows = SpreadsheetReader::read($tmp, 'xlsx');
        unlink($tmp);
        $this->assertSame(['No Anggota', 'Nama', 'No HP'], $rows[0]);
        $this->assertSame('081200001111', $rows[1][2]);
    }

    public function test_parse_file_excel_nyata(): void
    {
        Member::create(['no_anggota' => 'KP-0050', 'nama' => 'Lama', 'blok' => 'Z', 'no_rumah' => '9', 'tanggal_masuk' => '2024-01-01', 'status' => 'aktif']);
        $rows = SpreadsheetReader::read(base_path('tests/fixtures/anggota.xlsx'), 'xlsx');
        $res = app(MemberImportService::class)->parse($rows);

        $this->assertNull($res['error']);
        $this->assertSame(2, $res['header_row']);              // judul di baris 2 (baris 1 = judul laporan)
        $this->assertSame(['Hobi'], $res['unknown']);
        $items = collect($res['items'])->keyBy('line');
        $this->assertCount(5, $items);                         // baris kosong diabaikan

        $andi = $items[3];
        $this->assertSame([], $andi['errors']);
        $this->assertSame('KP-0101', $andi['data']['no_anggota']);
        $this->assertSame('081234567890', $andi['data']['no_hp']);   // 0 di depan dikembalikan
        $this->assertSame('2025-01-15', $andi['data']['tanggal_masuk']); // nomor seri tanggal Excel
        $this->assertSame(250000, $andi['data']['simpanan_sukarela']);
        $this->assertSame('12', $andi['data']['no_rumah']);

        $budi = $items[4];
        $this->assertSame([], $budi['errors']);
        $this->assertSame('Budi Santoso', $budi['data']['nama']);
        $this->assertSame('081298765432', $budi['data']['no_hp']);
        $this->assertSame('2025-02-20', $budi['data']['tanggal_masuk']);
        $this->assertNull($budi['data']['simpanan_pokok']);

        $this->assertContains('Nama kosong', $items[5]['errors']);

        $citra = implode(' | ', $items[6]['errors']);
        $this->assertStringContainsString('ganda di file', $citra);
        $this->assertStringContainsString('angka ilmiah', $citra);
        $this->assertStringContainsString('Tanggal masuk tidak dikenali', $citra);

        $dewi = $items[8];
        $this->assertContains('Tanggal masuk di masa depan', $dewi['errors']);
        $this->assertSame(100000, $dewi['data']['simpanan_pokok']);  // "Rp 100.000"
        $this->assertSame('+6285711112222', $dewi['data']['no_hp']);
    }

    public function test_alur_upload_pratinjau_simpan(): void
    {
        $admin = $this->admin();
        Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Sudah Ada', 'tanggal_masuk' => '2024-01-01', 'status' => 'aktif']);

        $csv = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($csv, "\xEF\xBB\xBFNo Anggota;Nama;Blok;No Rumah;No HP;Tanggal Masuk;Simpanan Pokok;Saldo Simpanan Wajib\n"
            .";Eko Prasetyo;E;5;081311112222;01/06/2025;;300000\n"
            ."KP-0001;Duplikat;E;6;;;;\n"
            .";Fitri;E;7;;;150000;\n");

        $this->actingAs($admin)->post(route('admin.members.import.upload'), [
            'file' => $this->upload($csv, 'warga.csv'), 'buat_akun' => 1, 'pokok_default' => 1,
        ])->assertRedirect(route('admin.members.import.preview'));

        $page = $this->actingAs($admin)->get(route('admin.members.import.preview'));
        $page->assertOk()->assertSee('Eko Prasetyo')->assertSee('sudah terdaftar')->assertSee('Impor 2 Anggota');
        $token = session('impor_anggota')['token'];

        // token salah ditolak
        $this->actingAs($admin)->post(route('admin.members.import.store'), ['token' => 'salah'])
            ->assertRedirect(route('admin.members.import'));
        $this->assertSame(1, Member::count());

        // upload ulang lalu simpan
        $this->actingAs($admin)->post(route('admin.members.import.upload'), [
            'file' => $this->upload($csv, 'warga.csv'), 'buat_akun' => 1, 'pokok_default' => 1,
        ]);
        $token = session('impor_anggota')['token'];
        $this->actingAs($admin)->post(route('admin.members.import.store'), ['token' => $token])
            ->assertRedirect(route('admin.members.import.result'));
        $this->actingAs($admin)->get(route('admin.members.import.result'))->assertOk()->assertSee('Kirim WA');

        $this->assertSame(3, Member::count());
        $eko = Member::firstWhere('nama', 'Eko Prasetyo');
        $this->assertSame('KP-0002', $eko->no_anggota);
        $this->assertSame('2025-06-01', $eko->tanggal_masuk->toDateString());
        $this->assertSame(['pokok' => 100000, 'wajib' => 300000, 'sukarela' => 0, 'total' => 400000], $eko->saldoSimpanan());
        $this->assertSame('081311112222', $eko->user->username);
        $fitri = Member::firstWhere('nama', 'Fitri');
        $this->assertSame('KP-0003', $fitri->no_anggota);
        $this->assertSame(150000, $fitri->saldoSimpanan()['pokok']);
        $this->assertSame(2, Saving::where('keterangan', 'Saldo awal (impor Excel)')->where('member_id', $eko->id)->count());
        unlink($csv);
    }

    public function test_file_tanpa_kolom_nama_dan_format_salah_ditolak(): void
    {
        $admin = $this->admin();
        $csv = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($csv, "Kode,Alamat\n1,Jl. Mawar\n");
        $this->actingAs($admin)->from(route('admin.members.import'))
            ->post(route('admin.members.import.upload'), ['file' => $this->upload($csv, 'x.csv')])
            ->assertSessionHas('error');

        $this->actingAs($admin)->from(route('admin.members.import'))
            ->post(route('admin.members.import.upload'), ['file' => $this->upload($csv, 'x.pdf')])
            ->assertSessionHas('error');
        unlink($csv);

        $bendahara = User::create(['name' => 'B', 'username' => 'b', 'role' => 'bendahara', 'password' => 'password123']);
        $this->actingAs($bendahara)->get(route('admin.members.import'))->assertOk();
        $anggota = User::create(['name' => 'A', 'username' => 'a', 'role' => 'anggota', 'password' => 'password123']);
        $this->actingAs($anggota)->get(route('admin.members.import'))->assertForbidden();
    }

    public function test_nomor_otomatis_tidak_bentrok_dengan_nomor_manual(): void
    {
        Member::create(['no_anggota' => 'KP-0001', 'nama' => 'Lama', 'tanggal_masuk' => '2024-01-01', 'status' => 'aktif']);
        $svc = app(MemberImportService::class);
        $parsed = $svc->parse([['Nama', 'No Anggota'], ['Otomatis', ''], ['Manual', 'KP-0002']]);
        $hasil = $svc->import($parsed['items'], false, false, $this->admin()->id);
        $this->assertCount(2, $hasil);
        $this->assertSame('KP-0002', Member::firstWhere('nama', 'Manual')->no_anggota);
        $this->assertSame('KP-0003', Member::firstWhere('nama', 'Otomatis')->no_anggota);
    }
}
