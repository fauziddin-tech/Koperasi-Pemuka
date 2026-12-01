<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Inventaris / aset tetap koperasi. Penyusutan metode garis lurus, dimulai pada bulan perolehan
 * dan dibebankan setiap akhir bulan:
 * akumulasi(t) = (harga - residu) x jumlah_akhir_bulan_yang_sudah_lewat / umur_bulan, maksimal (harga - residu).
 * Bila dilepas, penyusutan berhenti pada akhir bulan sebelum tanggal dilepas.
 */
class Asset extends Model
{
    public const KATEGORI = [
        'peralatan' => 'Peralatan Kantor',
        'elektronik' => 'Elektronik & Komputer',
        'furnitur' => 'Furnitur / Meubel',
        'kendaraan' => 'Kendaraan',
        'bangunan' => 'Bangunan',
        'tanah' => 'Tanah',
        'lainnya' => 'Lainnya',
    ];

    /** Umur ekonomis default (tahun) per kategori, mengikuti kebiasaan kelompok aset. */
    public const UMUR_DEFAULT = ['peralatan' => 4, 'elektronik' => 4, 'furnitur' => 4, 'kendaraan' => 8, 'bangunan' => 20, 'tanah' => 0, 'lainnya' => 4];

    public const SUMBER = [
        'beli' => 'Dibeli dengan kas koperasi',
        'hibah' => 'Hibah / sumbangan barang',
        'awal' => 'Sudah dimiliki sebelum aplikasi dipakai',
    ];

    public const KONDISI = ['baik' => 'Baik', 'rusak_ringan' => 'Rusak Ringan', 'rusak_berat' => 'Rusak Berat'];

    public const CARA_DILEPAS = ['dijual' => 'Dijual', 'rusak' => 'Rusak / dibuang', 'hilang' => 'Hilang', 'dihibahkan' => 'Dihibahkan ke pihak lain'];

    protected $fillable = [
        'kode', 'nama', 'kategori', 'jumlah', 'satuan', 'tanggal_perolehan', 'harga_perolehan', 'sumber', 'umur_bulan',
        'nilai_residu', 'lokasi', 'kondisi', 'status', 'tanggal_dilepas', 'cara_dilepas', 'nilai_jual', 'keterangan', 'created_by', 'kas_beli_id', 'kas_jual_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_perolehan' => 'date',
            'tanggal_dilepas' => 'date',
            'harga_perolehan' => 'integer',
            'nilai_residu' => 'integer',
            'nilai_jual' => 'integer',
            'umur_bulan' => 'integer',
            'jumlah' => 'integer',
        ];
    }

    public static function kodeBerikutnya(): string
    {
        $last = static::query()->where('kode', 'like', 'INV-%')->orderByDesc('kode')->value('kode');

        return 'INV-'.str_pad((string) ($last ? ((int) substr($last, 4)) + 1 : 1), 4, '0', STR_PAD_LEFT);
    }

    public function dimilikiPada(string $tgl): bool
    {
        return $this->tanggal_perolehan->toDateString() <= $tgl
            && ($this->tanggal_dilepas === null || $this->tanggal_dilepas->toDateString() > $tgl);
    }

    public function disusutkan(): bool
    {
        return $this->umur_bulan > 0 && $this->harga_perolehan > $this->nilai_residu;
    }

    /** Akumulasi penyusutan per akhir tanggal $tgl (dibatasi tanggal dilepas). */
    public function akumulasiPada(string $tgl): int
    {
        if (! $this->disusutkan() || $tgl < $this->tanggal_perolehan->toDateString()) {
            return 0;
        }
        $sampai = CarbonImmutable::parse($tgl);
        if ($this->tanggal_dilepas && $this->tanggal_dilepas->lt($sampai)) {
            $sampai = CarbonImmutable::parse($this->tanggal_dilepas);
        }
        $mulai = CarbonImmutable::parse($this->tanggal_perolehan);
        $bulan = ($sampai->year * 12 + $sampai->month) - ($mulai->year * 12 + $mulai->month) + ($sampai->isLastOfMonth() ? 1 : 0);
        if ($this->tanggal_dilepas && $sampai->isSameDay($this->tanggal_dilepas) && $sampai->isLastOfMonth()) {
            $bulan--; // dilepas tepat di akhir bulan: bulan itu tidak lagi disusutkan
        }
        $bulan = max(0, $bulan);
        $dasar = $this->harga_perolehan - $this->nilai_residu;

        return (int) min($dasar, intdiv($dasar * min($bulan, $this->umur_bulan), $this->umur_bulan));
    }

    public function nilaiBukuPada(string $tgl): int
    {
        return $this->harga_perolehan - $this->akumulasiPada($tgl);
    }

    /** Penyusutan yang dibebankan pada rentang tanggal (inklusif). */
    public function penyusutanAntara(?string $dari, string $sampai): int
    {
        $sebelum = $dari ? $this->akumulasiPada(CarbonImmutable::parse($dari)->subDay()->toDateString()) : 0;

        return max(0, $this->akumulasiPada($sampai) - $sebelum);
    }

    /** Laba (+) / rugi (-) pelepasan = nilai jual - nilai buku saat dilepas. */
    public function labaPelepasan(): int
    {
        return $this->status === 'dilepas' && $this->tanggal_dilepas
            ? $this->nilai_jual - $this->nilaiBukuPada($this->tanggal_dilepas->toDateString())
            : 0;
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI[$this->kategori] ?? $this->kategori;
    }

    public function umurTahun(): string
    {
        if ($this->umur_bulan <= 0) {
            return 'Tidak disusutkan';
        }
        $t = $this->umur_bulan / 12;

        return (fmod($t, 1.0) == 0.0 ? (int) $t : number_format($t, 1, ',', '.')).' tahun';
    }
}
