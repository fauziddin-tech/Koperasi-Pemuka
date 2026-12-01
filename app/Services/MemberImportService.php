<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\Saving;
use App\Models\Setting;
use App\Models\User;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Impor data anggota dari baris spreadsheet.
 * Kolom wajib: Nama. Kolom lain opsional; urutan bebas, dikenali dari judul kolom.
 */
class MemberImportService
{
    public const MAX_ROWS = 1000;

    /** kunci => [judul di template, contoh, alias judul lain] */
    public const COLUMNS = [
        'no_anggota' => ['No Anggota', 'KP-0101', ['no anggota', 'nomor anggota', 'no. anggota', 'id anggota', 'kode anggota']],
        'nama' => ['Nama', 'Ahmad Fauzi', ['nama', 'nama lengkap', 'nama anggota', 'name']],
        'nik' => ['NIK', '3201010101010001', ['nik', 'no ktp', 'ktp', 'nomor ktp']],
        'blok' => ['Blok', 'A', ['blok', 'block']],
        'no_rumah' => ['No Rumah', '12', ['no rumah', 'nomor rumah', 'no. rumah', 'rumah', 'nomor']],
        'no_hp' => ['No HP', '081234567890', ['no hp', 'hp', 'no wa', 'whatsapp', 'wa', 'telepon', 'no telp', 'nomor hp', 'handphone']],
        'alamat' => ['Alamat / Catatan', '', ['alamat', 'catatan', 'keterangan', 'alamat / catatan']],
        'tanggal_masuk' => ['Tanggal Masuk', '01/01/2026', ['tanggal masuk', 'tgl masuk', 'tanggal bergabung', 'tanggal daftar']],
        'simpanan_pokok' => ['Simpanan Pokok', '100000', ['simpanan pokok', 'pokok', 'saldo pokok']],
        'simpanan_wajib' => ['Saldo Simpanan Wajib', '600000', ['simpanan wajib', 'wajib', 'saldo wajib', 'saldo simpanan wajib']],
        'simpanan_sukarela' => ['Saldo Simpanan Sukarela', '0', ['simpanan sukarela', 'sukarela', 'saldo sukarela', 'saldo simpanan sukarela']],
    ];

    private static function norm(string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($s));
    }

    /**
     * @param  list<list<string>>  $rows
     * @return array{items: list<array>, header_row: int, unknown: list<string>, error: ?string}
     */
    public function parse(array $rows): array
    {
        $aliases = [];
        foreach (self::COLUMNS as $key => [$label, , $alts]) {
            foreach (array_merge([$label], $alts) as $a) {
                $aliases[self::norm($a)] = $key;
            }
        }

        // Cari baris judul (yang memuat kolom "Nama") di 10 baris pertama
        $headerIdx = null;
        $map = [];
        $unknown = [];
        foreach (array_slice($rows, 0, 10, true) as $i => $row) {
            $m = [];
            foreach ($row as $c => $title) {
                $k = $aliases[self::norm($title)] ?? null;
                if ($k && ! in_array($k, $m, true)) {
                    $m[$c] = $k;
                }
            }
            if (in_array('nama', $m, true)) {
                $headerIdx = $i;
                $map = $m;
                $unknown = array_values(array_filter(array_diff_key($row, $m), fn ($t) => trim($t) !== ''));
                break;
            }
        }
        if ($headerIdx === null) {
            return ['items' => [], 'header_row' => 0, 'unknown' => [], 'error' => 'Kolom "Nama" tidak ditemukan. Gunakan template impor, atau pastikan baris pertama berisi judul kolom.'];
        }

        $dataRows = array_slice($rows, $headerIdx + 1, null, true);
        $dataRows = array_filter($dataRows, fn ($r) => implode('', $r) !== '');
        if (count($dataRows) > self::MAX_ROWS) {
            return ['items' => [], 'header_row' => $headerIdx + 1, 'unknown' => $unknown, 'error' => 'Maksimal '.self::MAX_ROWS.' baris per impor. Pecah file menjadi beberapa bagian.'];
        }

        $existingNo = Member::pluck('no_anggota')->map(fn ($v) => strtoupper($v))->flip();
        $existingNik = Member::whereNotNull('nik')->pluck('nik')->flip();
        $existingRumah = Member::get(['nama', 'blok', 'no_rumah'])
            ->mapWithKeys(fn ($m) => [self::norm($m->nama.'|'.$m->blok.'|'.$m->no_rumah) => true]);
        $seenNo = [];
        $seenNik = [];

        $items = [];
        foreach ($dataRows as $i => $row) {
            $raw = [];
            foreach ($map as $c => $key) {
                $raw[$key] = trim((string) ($row[$c] ?? ''));
            }
            $items[] = $this->validateRow($i + 1, $raw, $existingNo, $existingNik, $existingRumah, $seenNo, $seenNik);
        }

        return ['items' => $items, 'header_row' => $headerIdx + 1, 'unknown' => $unknown, 'error' => null];
    }

    private function validateRow(int $line, array $raw, $existingNo, $existingNik, $existingRumah, array &$seenNo, array &$seenNik): array
    {
        $errors = [];
        $warnings = [];
        $d = [];

        $d['nama'] = Str::limit(preg_replace('/\s+/', ' ', $raw['nama'] ?? ''), 255, '');
        if ($d['nama'] === '') {
            $errors[] = 'Nama kosong';
        }

        $no = strtoupper(preg_replace('/\s+/', '', $raw['no_anggota'] ?? ''));
        if ($no !== '') {
            if (! preg_match('/^[A-Z0-9\-]{1,20}$/', $no)) {
                $errors[] = 'No anggota hanya boleh huruf, angka, dan strip (maks. 20)';
            } elseif (isset($existingNo[$no])) {
                $errors[] = "No anggota {$no} sudah terdaftar";
            } elseif (isset($seenNo[$no])) {
                $errors[] = "No anggota {$no} ganda di file";
            }
            $seenNo[$no] = true;
        }
        $d['no_anggota'] = $no;

        $nik = $raw['nik'] ?? '';
        if (preg_match('/e\+?\d+$/i', $nik)) {
            $errors[] = 'NIK terbaca sebagai angka ilmiah (mis. 3.2E+15). Format kolom NIK sebagai Teks di Excel';
            $nik = '';
        } else {
            $nik = preg_replace('/\D/', '', $nik);
            if ($nik !== '' && (strlen($nik) < 8 || strlen($nik) > 20)) {
                $errors[] = 'NIK harus 8–20 digit';
            } elseif ($nik !== '' && isset($existingNik[$nik])) {
                $warnings[] = 'NIK sudah dipakai anggota lain';
            } elseif ($nik !== '' && isset($seenNik[$nik])) {
                $warnings[] = 'NIK ganda di file';
            }
            if ($nik !== '') {
                $seenNik[$nik] = true;
            }
        }
        $d['nik'] = $nik ?: null;

        $d['blok'] = Str::limit($raw['blok'] ?? '', 20, '') ?: null;
        $d['no_rumah'] = Str::limit(preg_replace('/\.0+$/', '', $raw['no_rumah'] ?? ''), 20, '') ?: null;
        $d['alamat'] = Str::limit($raw['alamat'] ?? '', 500, '') ?: null;

        $hp = preg_replace('/[^0-9+]/', '', preg_replace('/\.0+$/', '', $raw['no_hp'] ?? ''));
        if (preg_match('/^8\d{7,12}$/', $hp)) {
            $hp = '0'.$hp; // Excel menghapus angka 0 di depan
        }
        if ($hp !== '' && ! preg_match('/^(\+?62|0)\d{7,13}$/', $hp)) {
            $warnings[] = 'No HP tidak dikenali ('.$hp.')';
        }
        $d['no_hp'] = $hp ?: null;

        $tgl = $this->parseDate($raw['tanggal_masuk'] ?? '');
        if ($tgl === false) {
            $errors[] = 'Tanggal masuk tidak dikenali (gunakan format tgl/bln/tahun)';
            $tgl = null;
        } elseif ($tgl && $tgl > today()->toDateString()) {
            $errors[] = 'Tanggal masuk di masa depan';
        }
        $d['tanggal_masuk'] = $tgl ?: today()->toDateString();

        foreach (['simpanan_pokok', 'simpanan_wajib', 'simpanan_sukarela'] as $k) {
            $v = $raw[$k] ?? '';
            $d[$k] = $v === '' ? null : (is_numeric($v) ? (int) round((float) $v) : Rupiah::parse($v));
            if ($d[$k] !== null && $d[$k] < 0) {
                $errors[] = 'Nominal simpanan tidak boleh minus';
            }
        }

        if ($d['nama'] !== '' && isset($existingRumah[self::norm($d['nama'].'|'.$d['blok'].'|'.$d['no_rumah'])])) {
            $warnings[] = 'Kemungkinan sudah terdaftar (nama & rumah sama)';
        }

        return ['line' => $line, 'data' => $d, 'errors' => $errors, 'warnings' => $warnings];
    }

    /** @return string|null|false  Y-m-d, null jika kosong, false jika tidak valid */
    private function parseDate(string $v): string|null|false
    {
        $v = trim($v);
        if ($v === '') {
            return null;
        }
        if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) {
            // Nomor seri tanggal Excel (hari sejak 1899-12-30)
            return CarbonImmutable::create(1899, 12, 30)->addDays((int) floor((float) $v))->toDateString();
        }
        foreach (['d/m/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d', 'Y/m/d', 'Y-m-d H:i:s', 'd/m/y'] as $fmt) {
            $dt = \DateTime::createFromFormat('!'.$fmt, $v);
            $err = \DateTime::getLastErrors();
            if ($dt && (! $err || ($err['warning_count'] === 0 && $err['error_count'] === 0)) && (int) $dt->format('Y') >= 1950) {
                return $dt->format('Y-m-d');
            }
        }

        return false;
    }

    /**
     * Simpan baris yang valid.
     *
     * @return list<array{member_id:int, no_anggota:string, nama:string, no_hp:?string, username:?string, password:?string}>
     */
    public function import(array $items, bool $buatAkun, bool $pokokDefault, int $userId): array
    {
        $pokokSetting = (int) Setting::get('simpanan_pokok');

        return DB::transaction(function () use ($items, $buatAkun, $pokokDefault, $userId, $pokokSetting) {
            $hasil = [];
            // Baris dengan no. anggota manual diproses dulu agar nomor otomatis tidak bentrok
            usort($items, fn ($a, $b) => [$a['data']['no_anggota'] === '', $a['line']] <=> [$b['data']['no_anggota'] === '', $b['line']]);
            foreach ($items as $item) {
                if ($item['errors']) {
                    continue;
                }
                $d = $item['data'];
                $no = $d['no_anggota'] ?: Member::nomorBerikutnya();
                $member = Member::create([
                    'no_anggota' => $no, 'nama' => $d['nama'], 'nik' => $d['nik'], 'blok' => $d['blok'],
                    'no_rumah' => $d['no_rumah'], 'no_hp' => $d['no_hp'], 'alamat' => $d['alamat'],
                    'tanggal_masuk' => $d['tanggal_masuk'], 'status' => 'aktif',
                ]);

                $pokok = $d['simpanan_pokok'] ?? ($pokokDefault ? $pokokSetting : 0);
                foreach (['pokok' => $pokok, 'wajib' => $d['simpanan_wajib'], 'sukarela' => $d['simpanan_sukarela']] as $jenis => $jumlah) {
                    if ($jumlah > 0) {
                        Saving::create([
                            'member_id' => $member->id, 'jenis' => $jenis, 'tipe' => 'setor', 'jumlah' => $jumlah,
                            'tanggal' => $d['tanggal_masuk'], 'keterangan' => 'Saldo awal (impor Excel)', 'created_by' => $userId,
                        ]);
                    }
                }

                $username = $password = null;
                if ($buatAkun) {
                    $password = Str::lower(Str::random(4)).random_int(1000, 9999);
                    $username = Str::lower($no);
                    while (User::where('username', $username)->exists()) {
                        $username = Str::lower($no).'-'.random_int(10, 99);
                    }
                    $user = User::create(['name' => $d['nama'], 'username' => $username, 'role' => 'anggota', 'password' => $password]);
                    $member->update(['user_id' => $user->id]);
                }
                $hasil[] = ['member_id' => $member->id, 'no_anggota' => $no, 'nama' => $d['nama'], 'no_hp' => $d['no_hp'], 'username' => $username, 'password' => $password];
            }
            ActivityLog::catat('anggota.impor', 'Impor '.count($hasil).' anggota dari Excel');

            return $hasil;
        });
    }
}
