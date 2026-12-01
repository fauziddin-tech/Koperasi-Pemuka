<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use App\Support\SpreadsheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class SecurityHardening2Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
    }

    /** PNG kecil (beberapa byte) yang mengaku berukuran sangat besar: pola "decompression bomb". */
    private function pngRaksasa(int $w, int $h): UploadedFile
    {
        $ihdr = pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0);
        $chunk = fn ($type, $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $png = "\x89PNG\r\n\x1a\n".$chunk('IHDR', $ihdr).$chunk('IDAT', gzcompress('')).$chunk('IEND', '');

        return UploadedFile::fake()->createWithContent('besar.png', $png);
    }

    public function test_header_csp_dengan_nonce_dan_skrip_inline_membawa_nonce(): void
    {
        $res = $this->get('/login')->assertOk();
        $csp = (string) $res->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9]{32})'/", $csp);
        preg_match("/'nonce-([A-Za-z0-9]{32})'/", $csp, $m);
        $this->assertStringContainsString('<script nonce="'.$m[1].'">', $res->getContent());
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('onclick=', $res->getContent());

        // nonce berbeda di setiap permintaan
        $this->assertNotSame($csp, (string) $this->get('/login')->headers->get('Content-Security-Policy'));
    }

    public function test_tidak_ada_handler_inline_tersisa_di_view(): void
    {
        $sisa = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $f) {
            if ($f->isFile() && preg_match('/\son[a-z]+="|<script>/', file_get_contents($f->getPathname()))) {
                $sisa[] = $f->getFilename();
            }
        }
        $this->assertSame([], $sisa, 'Handler inline / <script> tanpa nonce akan diblokir CSP.');
    }

    public function test_foto_beresolusi_ekstrem_ditolak(): void
    {
        $admin = $this->admin();
        $m = Member::create(['no_anggota' => 'KP-0001', 'nama' => 'A', 'tanggal_masuk' => today(), 'status' => 'aktif']);
        $this->actingAs($admin)->post(route('foto.store', $m), ['foto' => $this->pngRaksasa(30000, 30000)])
            ->assertSessionHas('error');
        $this->assertNull($m->fresh()->foto_path);
    }

    public function test_excel_terlalu_banyak_baris_ditolak(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::CREATE);
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1048576"><c r="A1048576" t="inlineStr"><is><t>x</t></is></c></row></sheetData></worksheet>');
        $zip->close();

        $this->expectException(RuntimeException::class);
        try {
            SpreadsheetReader::read($tmp, 'xlsx');
        } finally {
            @unlink($tmp);
        }
    }

    public function test_alamat_gateway_wa_internal_ditolak(): void
    {
        $admin = $this->admin();
        foreach (['https://127.0.0.1', 'https://localhost', 'https://192.168.1.5/api', 'https://169.254.169.254'] as $url) {
            $this->actingAs($admin)->put(route('admin.wa.update'), ['aktif' => 1, 'provider' => 'wablas', 'token' => 'x', 'url' => $url, 'hari' => '3,0', 'ulang' => 7, 'template' => 'x {nama}'])
                ->assertSessionHasErrors('url');
        }
    }
}
