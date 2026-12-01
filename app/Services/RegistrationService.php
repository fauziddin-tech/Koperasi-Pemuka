<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\Registration;
use App\Models\Saving;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RegistrationService
{
    public function __construct(private MemberAccountService $akun) {}

    /** Alasan pengajuan tidak bisa dikirim (No. HP sudah anggota / masih menunggu), atau null. */
    public function cekDuplikat(string $noHp, ?string $nik): ?string
    {
        $sudahAnggota = Member::where('status', 'aktif')->get(['no_hp', 'nik'])->contains(
            fn (Member $m) => MemberAccountService::canonicalPhone($m->no_hp) === $noHp || ($nik && $m->nik === $nik)
        );
        if ($sudahAnggota) {
            return 'No. HP atau NIK ini sudah terdaftar sebagai anggota aktif. Silakan masuk ke portal, atau hubungi pengurus bila lupa PIN.';
        }
        if (Registration::where('status', 'menunggu')->where(fn ($q) => $q->where('no_hp', $noHp)->when($nik, fn ($w) => $w->orWhere('nik', $nik)))->exists()) {
            return 'Sudah ada pengajuan pendaftaran dengan No. HP / NIK ini yang sedang menunggu diproses pengurus.';
        }

        return null;
    }

    /**
     * Terima pendaftaran: buat data anggota, opsional akun portal & setoran simpanan pokok.
     *
     * @return array{0: Member, 1: ?string} anggota baru dan PIN (bila akun dibuat)
     */
    public function terima(Registration $r, array $opsi, int $userId): array
    {
        if ($r->status !== 'menunggu') {
            throw new InvalidArgumentException('Pendaftaran ini sudah diproses.');
        }

        return DB::transaction(function () use ($r, $opsi, $userId) {
            $r = Registration::lockForUpdate()->findOrFail($r->id);
            if ($r->status !== 'menunggu') {
                throw new InvalidArgumentException('Pendaftaran ini sudah diproses.');
            }
            $member = Member::create([
                'no_anggota' => $opsi['no_anggota'], 'nama' => $r->nama, 'nik' => $r->nik,
                'blok' => $r->blok, 'no_rumah' => $r->no_rumah, 'no_hp' => $r->no_hp, 'alamat' => $r->alamat,
                'tanggal_masuk' => $opsi['tanggal_masuk'], 'status' => 'aktif',
            ]);
            $pin = ! empty($opsi['buat_akun']) ? $this->akun->buatAtauReset($member) : null;
            if (! empty($opsi['bayar_pokok']) && ($pokok = (int) Setting::get('simpanan_pokok')) > 0) {
                Saving::create([
                    'member_id' => $member->id, 'jenis' => 'pokok', 'tipe' => 'setor', 'jumlah' => $pokok,
                    'tanggal' => $opsi['tanggal_masuk'], 'keterangan' => 'Simpanan pokok saat pendaftaran',
                    'created_by' => $userId, 'kas_account_id' => $opsi['kas_account_id'] ?? null,
                ]);
            }
            $r->update(['status' => 'diterima', 'member_id' => $member->id, 'diproses_oleh' => $userId, 'diproses_at' => now()]);
            ActivityLog::catat('pendaftaran.terima', "Pendaftaran {$r->kode} diterima sebagai anggota {$member->no_anggota} {$member->nama}");

            return [$member, $pin];
        });
    }

    public function tolak(Registration $r, string $alasan, int $userId): void
    {
        if ($r->status !== 'menunggu') {
            throw new InvalidArgumentException('Pendaftaran ini sudah diproses.');
        }
        $r->update(['status' => 'ditolak', 'alasan_tolak' => $alasan, 'diproses_oleh' => $userId, 'diproses_at' => now()]);
        ActivityLog::catat('pendaftaran.tolak', "Pendaftaran {$r->kode} ({$r->nama}) ditolak: {$alasan}");
    }

    /** Pesan WA ke pendaftar setelah diproses (untuk ditolak; yang diterima memakai pesan info login). */
    public static function pesanStatus(Registration $r): string
    {
        $nama = Setting::get('nama_koperasi');
        if ($r->status === 'ditolak') {
            return "Assalamualaikum / Salam sejahtera Bapak/Ibu {$r->nama},\n\nMohon maaf, pengajuan pendaftaran anggota {$nama} (kode {$r->kode}) belum dapat kami terima.\nAlasan: {$r->alasan_tolak}\n\nSilakan hubungi pengurus bila ada pertanyaan. Terima kasih.";
        }

        return "Assalamualaikum / Salam sejahtera Bapak/Ibu {$r->nama},\n\nPengajuan pendaftaran Anda (kode {$r->kode}) telah DITERIMA. Selamat bergabung di {$nama}!"
            .($r->member ? "\nNo. Anggota: {$r->member->no_anggota}" : '')."\n\nTerima kasih.";
    }
}
