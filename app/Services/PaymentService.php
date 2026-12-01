<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Loan;
use App\Models\Member;
use App\Models\PaymentConfirmation;
use App\Models\Setting;
use App\Models\WaMessage;
use App\Support\Rupiah;
use App\Support\WhatsApp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Konfirmasi pembayaran angsuran lewat transfer bank (bukti transfer dicek manual oleh pengurus). */
class PaymentService
{
    public function __construct(private LoanService $loans, private WhatsAppGateway $gateway) {}

    /** Total tagihan N angsuran berikutnya (pokok + bunga). */
    public function tagihan(Loan $loan, int $n): int
    {
        return (int) $loan->installments()->whereNull('tanggal_bayar')->orderBy('angsuran_ke')->limit($n)->get()
            ->sum(fn ($i) => $i->pokok + $i->bunga);
    }

    public function kirimKonfirmasi(Member $member, Loan $loan, array $data, UploadedFile $bukti): PaymentConfirmation
    {
        if ($loan->member_id !== $member->id || $loan->status !== 'aktif') {
            throw new InvalidArgumentException('Pinjaman tidak dapat dibayar.');
        }
        if (PaymentConfirmation::where('loan_id', $loan->id)->where('status', 'menunggu')->exists()) {
            throw new InvalidArgumentException('Masih ada konfirmasi transfer yang menunggu pengecekan pengurus untuk pinjaman ini.');
        }
        $sisa = $loan->installments()->whereNull('tanggal_bayar')->count();
        $n = max(1, min($sisa, (int) $data['jumlah_angsuran']));

        $conf = PaymentConfirmation::create([
            'member_id' => $member->id, 'loan_id' => $loan->id, 'jenis' => 'angsuran',
            'jumlah_angsuran' => $n, 'jumlah_tagihan' => $this->tagihan($loan, $n),
            'jumlah_transfer' => $data['jumlah_transfer'], 'tanggal_transfer' => $data['tanggal_transfer'],
            'rekening_tujuan' => $data['rekening_tujuan'], 'bank_pengirim' => $data['bank_pengirim'],
            'nama_pengirim' => $data['nama_pengirim'], 'catatan' => $data['catatan'] ?? null,
            'bukti_path' => $this->simpanBukti($bukti, $member->id), 'status' => 'menunggu',
        ]);
        ActivityLog::catat('transfer.konfirmasi', "{$member->nama} mengirim konfirmasi transfer ".Rupiah::format($conf->jumlah_transfer)." untuk {$loan->no_pinjaman}");

        // Beri tahu pengurus (bila gateway & nomor WA pengurus diisi)
        if ($this->gateway->siap() && ($noPengurus = (string) Setting::get('no_wa_koperasi'))) {
            $pesan = "Konfirmasi transfer baru\n{$member->nama} ({$member->no_anggota})\nPinjaman {$loan->no_pinjaman}, {$n} angsuran\nTransfer ".Rupiah::format($conf->jumlah_transfer).' tgl '.tgl($conf->tanggal_transfer).' ke '.$conf->rekening_tujuan."\n\nCek: ".route('admin.transfers.show', $conf);
            $this->kirimWa(null, $noPengurus, $pesan, 'transfer-baru');
        }

        return $conf;
    }

    /** @return list<\App\Models\Installment> */
    public function terima(PaymentConfirmation $conf, int $jumlahAngsuran, int $denda, int $userId, ?int $kasId = null): array
    {
        $kasId ??= $conf->kasTujuanId();

        return DB::transaction(function () use ($conf, $jumlahAngsuran, $denda, $userId, $kasId) {
            $conf = PaymentConfirmation::lockForUpdate()->findOrFail($conf->id);
            if ($conf->status !== 'menunggu') {
                throw new InvalidArgumentException('Konfirmasi ini sudah diproses.');
            }
            $dibayar = $this->loans->bayar($conf->loan, $jumlahAngsuran, $conf->tanggal_transfer->toDateString(), $denda, $userId, 'transfer', $conf->id, $kasId);
            $conf->update(['status' => 'diterima', 'jumlah_angsuran' => count($dibayar), 'denda' => $denda, 'diproses_oleh' => $userId, 'diproses_at' => now()]);
            ActivityLog::catat('transfer.terima', "Konfirmasi transfer #{$conf->id} {$conf->member->nama} diterima (".count($dibayar).' angsuran)');

            $loan = $conf->loan->fresh('installments');
            $pesan = 'Assalamualaikum / Salam sejahtera Bapak/Ibu '.$conf->member->nama.",\n\nTransfer Anda sebesar ".Rupiah::format($conf->jumlah_transfer).' tanggal '.tgl($conf->tanggal_transfer, 'd F Y')
                ." sudah DITERIMA untuk angsuran ke-".collect($dibayar)->pluck('angsuran_ke')->implode(', ')." pinjaman {$loan->no_pinjaman}.\n"
                .($loan->status === 'lunas' ? "Pinjaman Anda sekarang LUNAS. Terima kasih!\n" : 'Sisa tagihan: '.Rupiah::format($loan->sisaTagihan()).".\n")
                ."\nTerima kasih.\n- ".Setting::get('nama_koperasi');
            $this->kirimWa($conf->member, $conf->member->no_hp, $pesan, 'transfer-ok');

            return $dibayar;
        });
    }

    public function tolak(PaymentConfirmation $conf, string $alasan, int $userId): void
    {
        if ($conf->status !== 'menunggu') {
            throw new InvalidArgumentException('Konfirmasi ini sudah diproses.');
        }
        $conf->update(['status' => 'ditolak', 'alasan_tolak' => $alasan, 'diproses_oleh' => $userId, 'diproses_at' => now()]);
        ActivityLog::catat('transfer.tolak', "Konfirmasi transfer #{$conf->id} {$conf->member->nama} ditolak: {$alasan}");
        $pesan = 'Assalamualaikum / Salam sejahtera Bapak/Ibu '.$conf->member->nama.",\n\nMohon maaf, konfirmasi transfer Anda sebesar ".Rupiah::format($conf->jumlah_transfer).' tanggal '.tgl($conf->tanggal_transfer, 'd F Y')
            ." BELUM DAPAT DITERIMA.\nAlasan: {$alasan}\n\nSilakan kirim ulang konfirmasi di portal anggota atau hubungi pengurus.\n- ".Setting::get('nama_koperasi');
        $this->kirimWa($conf->member, $conf->member->no_hp, $pesan, 'transfer-tolak');
    }

    /** Pesan WA status untuk anggota (dipakai juga sebagai tautan wa.me bila gateway belum aktif). */
    public static function pesanStatus(PaymentConfirmation $conf): string
    {
        return $conf->status === 'diterima'
            ? 'Transfer Anda sebesar '.Rupiah::format($conf->jumlah_transfer).' sudah kami terima untuk pinjaman '.$conf->loan->no_pinjaman.'. Terima kasih. - '.Setting::get('nama_koperasi')
            : 'Konfirmasi transfer Anda sebesar '.Rupiah::format($conf->jumlah_transfer).' belum dapat diterima. Alasan: '.$conf->alasan_tolak.' - '.Setting::get('nama_koperasi');
    }

    private function kirimWa(?Member $member, ?string $noHp, string $pesan, string $jenis): void
    {
        if (! $noHp || ! WhatsApp::normalisasi($noHp) || ! $this->gateway->siap() || ! (Setting::get('wa_aktif') || Setting::get('wa_wajib_aktif'))) {
            return;
        }
        $r = $this->gateway->kirim($noHp, $pesan);
        WaMessage::create([
            'member_id' => $member?->id, 'jenis' => $jenis, 'no_hp' => $noHp, 'pesan' => $pesan, 'provider' => $this->gateway->provider(),
            'status' => $r['ok'] ? ($this->gateway->provider() === 'uji' ? 'uji' : 'terkirim') : 'gagal', 'respons' => $r['respons'],
        ]);
    }

    /** Simpan bukti transfer ke storage privat. Gambar diperkecil (maks. 1600 px) & EXIF dibuang bila GD tersedia. */
    private function simpanBukti(UploadedFile $file, int $memberId): string
    {
        $path = $file->getRealPath();
        $isPdf = str_starts_with((string) file_get_contents($path, false, null, 0, 5), '%PDF-');
        $bytes = (string) file_get_contents($path);
        $ext = 'pdf';
        if (! $isPdf) {
            $info = @getimagesize($path);
            if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                throw new InvalidArgumentException('Bukti transfer harus berupa foto (JPG/PNG/WEBP) atau PDF.');
            }
            if (\App\Support\ImageGuard::terlaluBesar($info)) {
                throw new InvalidArgumentException('Resolusi foto bukti transfer terlalu besar. Kirim tangkapan layar atau foto yang lebih kecil.');
            }
            $ext = $info[2] === IMAGETYPE_PNG ? 'png' : ($info[2] === IMAGETYPE_WEBP ? 'webp' : 'jpg');
            if (\App\Support\ImageGuard::bolehDiolah($info) && function_exists('imagecreatefromstring') && ($src = @imagecreatefromstring($bytes))) {
                [$w, $h] = [imagesx($src), imagesy($src)];
                $scale = min(1, 1600 / max($w, $h));
                $dst = imagecreatetruecolor(max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
                ob_start();
                imagejpeg($dst, null, 85);
                $bytes = (string) ob_get_clean();
                $ext = 'jpg';
            }
        }
        $rel = 'bukti/'.$memberId.'-'.now()->format('Ymd').'-'.Str::lower(Str::random(10)).'.'.$ext;
        $full = storage_path('app/private/'.$rel);
        @mkdir(dirname($full), 0755, true);
        file_put_contents($full, $bytes);

        return $rel;
    }
}
