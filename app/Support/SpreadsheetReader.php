<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca spreadsheet ringan tanpa library eksternal.
 * Mendukung .xlsx (sheet pertama) dan .csv (pemisah ; , atau tab).
 * Hasil: daftar baris, tiap baris = array string (kolom 0..n).
 */
class SpreadsheetReader
{
    /** Batas aman untuk impor (data anggota satu perumahan jauh di bawah ini). */
    public const MAKS_BARIS = 5000;

    public const MAKS_KOLOM = 50;

    public const MAKS_ISI = 20 * 1024 * 1024; // ukuran isi XML setelah diekstrak

    /** @return list<list<string>> */
    public static function read(string $path, string $extension): array
    {
        return match (strtolower($extension)) {
            'xlsx' => self::readXlsx($path),
            'csv', 'txt' => self::readCsv($path),
            default => throw new RuntimeException('Format file tidak didukung. Gunakan .xlsx atau .csv.'),
        };
    }

    /** @return list<list<string>> */
    public static function readCsv(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = collect([';', ',', "\t"])->sortByDesc(fn ($d) => substr_count($firstLine, $d))->first();

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $content);
        rewind($fh);
        $rows = [];
        while (($row = fgetcsv($fh, 0, $delimiter, '"', '')) !== false) {
            $rows[] = array_map(fn ($v) => trim((string) $v), $row);
        }
        fclose($fh);

        return $rows;
    }

    /** @return list<list<string>> */
    public static function readXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Server tidak mendukung file .xlsx (ekstensi PHP zip tidak aktif). Simpan file sebagai CSV lalu upload ulang.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Excel tidak bisa dibuka. Pastikan formatnya .xlsx (bukan .xls lama).');
        }
        try {
            // Tolak "zip bomb": file kecil yang mengembang menjadi ratusan MB saat dibuka.
            foreach ($zip->count() ? range(0, $zip->count() - 1) : [] as $i) {
                if (($zip->statIndex($i)['size'] ?? 0) > self::MAKS_ISI) {
                    throw new RuntimeException('Isi file Excel terlalu besar. Pecah menjadi beberapa file (maks. '.self::MAKS_BARIS.' baris).');
                }
            }
            $shared = [];
            if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
                foreach (self::xml($xml)->si as $si) {
                    $shared[] = self::textOf($si);
                }
            }
            $sheetPath = self::firstSheetPath($zip);
            $sheetXml = $zip->getFromName($sheetPath);
            if ($sheetXml === false) {
                throw new RuntimeException('Sheet pertama tidak ditemukan di file Excel.');
            }
            $rows = [];
            foreach (self::xml($sheetXml)->sheetData->row as $row) {
                $r = (int) $row['r'] - 1;
                if ($r >= self::MAKS_BARIS) {
                    throw new RuntimeException('File berisi lebih dari '.self::MAKS_BARIS.' baris. Pecah menjadi beberapa file.');
                }
                $cells = [];
                foreach ($row->c as $c) {
                    $col = self::colIndex((string) $c['r']);
                    if ($col >= self::MAKS_KOLOM) {
                        continue; // kolom jauh di kanan tidak dipakai
                    }
                    $type = (string) $c['t'];
                    $value = match ($type) {
                        's' => $shared[(int) $c->v] ?? '',
                        'inlineStr' => self::textOf($c->is),
                        'b' => ((string) $c->v) === '1' ? 'TRUE' : 'FALSE',
                        default => (string) $c->v,
                    };
                    $cells[$col] = trim($value);
                }
                if ($cells) {
                    $max = max(array_keys($cells));
                    $line = array_fill(0, $max + 1, '');
                    foreach ($cells as $i => $v) {
                        $line[$i] = $v;
                    }
                    $rows[$r >= 0 ? $r : count($rows)] = $line;
                }
            }
            if (! $rows) {
                return [];
            }
            // Isi baris kosong agar indeks = nomor baris Excel - 1
            $full = array_fill(0, max(array_keys($rows)) + 1, []);
            foreach ($rows as $i => $line) {
                $full[$i] = $line;
            }

            return $full;
        } finally {
            $zip->close();
        }
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== false && $rels !== false) {
            $wbXml = self::xml($wb);
            $sheet = $wbXml->sheets->sheet[0] ?? null;
            if ($sheet) {
                $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                foreach (self::xml($rels)->Relationship as $rel) {
                    if ((string) $rel['Id'] === $rid) {
                        $target = ltrim((string) $rel['Target'], '/');

                        return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function xml(string $xml): SimpleXMLElement
    {
        $el = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if ($el === false) {
            throw new RuntimeException('Isi file Excel rusak / tidak valid.');
        }

        return $el;
    }

    private static function textOf(?SimpleXMLElement $node): string
    {
        if (! $node) {
            return '';
        }
        if (isset($node->t)) {
            return (string) $node->t;
        }
        $s = '';
        foreach ($node->r as $run) {
            $s .= (string) $run->t;
        }

        return $s;
    }

    private static function colIndex(string $ref): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($ref));
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return max(0, $n - 1);
    }
}
