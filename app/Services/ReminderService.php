<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Installment;
use App\Models\Member;
use App\Models\Saving;
use App\Models\Setting;
use App\Models\WaMessage;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;

/**
 * Pengingat jatuh tempo angsuran otomatis via WhatsApp.
 * Aman dijalankan berkali-kali dalam sehari: setiap jenis pengingat hanya dikirim sekali per angsuran
 * (pengingat terlambat diulang paling cepat tiap N hari).
 */
class ReminderService
{
    public const MAX_PER_RUN = 150;

    public const TEMPLATE_DEFAULT = "Assalamualaikum / Salam sejahtera Bapak/Ibu {nama},\n\n{status}\n\nPinjaman: {no_pinjaman}\nAngsuran ke: {angsuran_ke} dari {tenor}\nJumlah: {jumlah}\nJatuh tempo: {jatuh_tempo}\n\nMohon abaikan pesan ini bila sudah membayar. Terima kasih.\n- {koperasi}";

    public const TEMPLATE_WAJIB_DEFAULT = "Assalamualaikum / Salam sejahtera Bapak/Ibu {nama},\n\nMengingatkan simpanan wajib bulan {periode} sebesar {nominal} belum tercatat.{tunggakan}\n\nPembayaran dapat diserahkan kepada bendahara. Mohon abaikan pesan ini bila sudah membayar. Terima kasih.\n- {koperasi}";

    public function __construct(private WhatsAppGateway $gateway) {}

    /** Hari-hari sebelum jatuh tempo, mis. "3,0" -> [3, 0]. */
    public static function hariPengingat(): array
    {
        $list = collect(explode(',', (string) Setting::get('wa_hari')))
            ->map(fn ($v) => trim($v))->filter(fn ($v) => $v !== '' && ctype_digit($v))
            ->map(fn ($v) => min(30, (int) $v))->unique()->sort()->values()->all();

        return $list ?: [3, 0];
    }

    /**
     * @return array{terkirim:int, gagal:int, tanpa_hp:int, dilewati:int, nonaktif:bool, detail:list<string>}
     */
    public function jalankan(bool $dryRun = false, ?CarbonImmutable $hariIni = null): array
    {
        $hasil = ['terkirim' => 0, 'gagal' => 0, 'tanpa_hp' => 0, 'dilewati' => 0, 'nonaktif' => false, 'detail' => []];
        $angsuranAktif = (bool) Setting::get('wa_aktif');
        $wajibAktif = (bool) Setting::get('wa_wajib_aktif');
        if (! $angsuranAktif && ! $wajibAktif) {
            $hasil['nonaktif'] = true;
            $hasil['detail'][] = 'Pengingat otomatis sedang nonaktif (Pengaturan › WhatsApp).';

            return $hasil;
        }
        if (! $this->gateway->siap()) {
            $hasil['nonaktif'] = true;
            $hasil['detail'][] = 'Token gateway WhatsApp belum diisi.';

            return $hasil;
        }

        $today = ($hariIni ?? CarbonImmutable::today())->startOfDay();
        if ($angsuranAktif) {
            $this->pengingatAngsuran($hasil, $today, $dryRun);
        }
        if ($wajibAktif) {
            $this->pengingatWajib($hasil, $today, $dryRun);
        }

        if (! $dryRun && ($hasil['terkirim'] || $hasil['gagal'])) {
            ActivityLog::create(['aksi' => 'wa.pengingat', 'keterangan' => "Pengingat WA: {$hasil['terkirim']} terkirim, {$hasil['gagal']} gagal", 'ip' => request()?->ip()]);
        }

        return $hasil;
    }

    private function pengingatAngsuran(array &$hasil, CarbonImmutable $today, bool $dryRun): void
    {
        $hari = self::hariPengingat();
        $ulang = max(0, (int) Setting::get('wa_ulang'));
        $batas = $today->addDays(max($hari))->toDateString();

        $items = Installment::with('loan.member')->whereNull('tanggal_bayar')
            ->whereDate('jatuh_tempo', '<=', $batas)
            ->whereHas('loan', fn ($q) => $q->where('status', 'aktif'))
            ->orderBy('jatuh_tempo')->get();

        foreach ($items as $inst) {
            if ($hasil['terkirim'] + $hasil['gagal'] >= self::MAX_PER_RUN) {
                $hasil['detail'][] = 'Batas '.self::MAX_PER_RUN.' pesan per proses tercapai; sisanya dikirim pada proses berikutnya.';
                break;
            }
            $selisih = (int) $today->diffInDays(CarbonImmutable::parse($inst->jatuh_tempo), false); // >0: belum jatuh tempo

            if ($selisih >= 0) {
                $x = collect($hari)->filter(fn ($h) => $h >= $selisih)->min();
                if ($x === null) {
                    continue;
                }
                $jenis = 'h-'.$x;
                if (WaMessage::where('installment_id', $inst->id)->where('jenis', $jenis)->whereIn('status', ['terkirim', 'uji'])->exists()) {
                    continue;
                }
                $status = $selisih === 0 ? 'Angsuran Anda jatuh tempo HARI INI.' : "Angsuran Anda akan jatuh tempo {$selisih} hari lagi.";
            } else {
                if ($ulang === 0 && WaMessage::where('installment_id', $inst->id)->where('jenis', 'telat')->whereIn('status', ['terkirim', 'uji'])->exists()) {
                    continue;
                }
                $terakhir = WaMessage::where('installment_id', $inst->id)->where('jenis', 'telat')->whereIn('status', ['terkirim', 'uji'])->max('created_at');
                if ($terakhir && $ulang > 0 && CarbonImmutable::parse($terakhir)->startOfDay()->gt($today->subDays($ulang))) {
                    continue;
                }
                $jenis = 'telat';
                $status = 'Angsuran Anda telah LEWAT jatuh tempo '.abs($selisih).' hari. Mohon segera melakukan pembayaran.';
            }

            $member = $inst->loan->member;
            if (! $member->no_hp) {
                $hasil['tanpa_hp']++;
                continue;
            }
            $pesan = self::render($inst, $status);

            if ($dryRun) {
                $hasil['dilewati']++;
                $hasil['detail'][] = "[uji] {$member->nama} ({$jenis})";
                continue;
            }

            $kirim = $this->gateway->kirim($member->no_hp, $pesan);
            WaMessage::create([
                'member_id' => $member->id, 'installment_id' => $inst->id, 'jenis' => $jenis, 'no_hp' => $member->no_hp,
                'pesan' => $pesan, 'provider' => $this->gateway->provider(),
                'status' => $kirim['ok'] ? ($this->gateway->provider() === 'uji' ? 'uji' : 'terkirim') : 'gagal',
                'respons' => $kirim['respons'],
            ]);
            $kirim['ok'] ? $hasil['terkirim']++ : $hasil['gagal']++;
            $hasil['detail'][] = ($kirim['ok'] ? 'Terkirim: ' : 'Gagal: ')."{$member->nama} ({$jenis})";
        }
    }

    /**
     * Pengingat simpanan wajib bulan berjalan:
     *  - "wajib-1" mulai tanggal wa_wajib_tanggal (default 5),
     *  - "wajib-2" mulai tanggal wa_wajib_ulang (default 20, 0 = tidak ada pengingat kedua),
     * hanya untuk anggota aktif yang simpanan wajib periode bulan ini belum tercatat.
     */
    private function pengingatWajib(array &$hasil, CarbonImmutable $today, bool $dryRun): void
    {
        $nominal = (int) Setting::get('simpanan_wajib');
        if ($nominal <= 0) {
            $hasil['detail'][] = 'Nominal simpanan wajib di Pengaturan masih 0; pengingat simpanan wajib dilewati.';

            return;
        }
        $tgl1 = max(1, min(28, (int) Setting::get('wa_wajib_tanggal')));
        $tgl2 = (int) Setting::get('wa_wajib_ulang');
        $jenis = match (true) {
            $tgl2 > $tgl1 && $today->day >= min(28, $tgl2) => 'wajib-2',
            $today->day >= $tgl1 => 'wajib-1',
            default => null,
        };
        if (! $jenis) {
            return;
        }
        $periode = $today->format('Y-m');
        $sudahBayar = Saving::where('jenis', 'wajib')->where('tipe', 'setor')->where('periode', $periode)->pluck('member_id')->flip();
        $sudahDiingatkan = WaMessage::where('jenis', $jenis)->where('periode', $periode)->whereIn('status', ['terkirim', 'uji'])->pluck('member_id')->flip();

        $members = Member::aktif()->whereDate('tanggal_masuk', '<=', $today->toDateString())->orderBy('blok')->orderBy('no_rumah')->get();
        foreach ($members as $m) {
            if (isset($sudahBayar[$m->id]) || isset($sudahDiingatkan[$m->id])) {
                continue;
            }
            if ($hasil['terkirim'] + $hasil['gagal'] >= self::MAX_PER_RUN) {
                $hasil['detail'][] = 'Batas '.self::MAX_PER_RUN.' pesan per proses tercapai; sisanya dikirim pada proses berikutnya.';
                break;
            }
            if (! $m->no_hp) {
                $hasil['tanpa_hp']++;
                continue;
            }
            $pesan = self::renderWajib($m, $today, $nominal);
            if ($dryRun) {
                $hasil['dilewati']++;
                $hasil['detail'][] = "[uji] {$m->nama} ({$jenis})";
                continue;
            }
            $kirim = $this->gateway->kirim($m->no_hp, $pesan);
            WaMessage::create([
                'member_id' => $m->id, 'jenis' => $jenis, 'periode' => $periode, 'no_hp' => $m->no_hp, 'pesan' => $pesan,
                'provider' => $this->gateway->provider(),
                'status' => $kirim['ok'] ? ($this->gateway->provider() === 'uji' ? 'uji' : 'terkirim') : 'gagal',
                'respons' => $kirim['respons'],
            ]);
            $kirim['ok'] ? $hasil['terkirim']++ : $hasil['gagal']++;
            $hasil['detail'][] = ($kirim['ok'] ? 'Terkirim: ' : 'Gagal: ')."{$m->nama} ({$jenis})";
        }
    }

    /** Daftar periode (YYYY-MM) simpanan wajib yang belum tercatat, maks. 12 bulan terakhir s.d. bulan $sampai. */
    public static function periodeBelumBayar(Member $m, CarbonImmutable $sampai): array
    {
        $mulai = CarbonImmutable::parse($m->tanggal_masuk)->startOfMonth();
        $batasAwal = $sampai->startOfMonth()->subMonths(11);
        if ($mulai->lt($batasAwal)) {
            $mulai = $batasAwal;
        }
        $sudah = $m->savings()->where('jenis', 'wajib')->where('tipe', 'setor')->whereNotNull('periode')->pluck('periode')->flip();
        $belum = [];
        for ($p = $mulai; $p->lte($sampai->startOfMonth()); $p = $p->addMonth()) {
            if (! isset($sudah[$p->format('Y-m')])) {
                $belum[] = $p->format('Y-m');
            }
        }

        return $belum;
    }

    public static function renderWajib(Member $m, CarbonImmutable $today, int $nominal): string
    {
        $tpl = (string) (Setting::get('wa_wajib_template') ?: self::TEMPLATE_WAJIB_DEFAULT);
        $belum = self::periodeBelumBayar($m, $today);
        $n = max(1, count($belum));
        $tunggakan = $n > 1
            ? "\nTotal simpanan wajib yang belum tercatat: {$n} bulan (".collect($belum)->map(fn ($p) => tgl($p.'-01', 'M Y'))->implode(', ').') = '.Rupiah::format($n * $nominal).'.'
            : '';

        return strtr($tpl, [
            '{nama}' => $m->nama,
            '{no_anggota}' => $m->no_anggota,
            '{periode}' => tgl($today->startOfMonth(), 'F Y'),
            '{nominal}' => Rupiah::format($nominal),
            '{tunggakan}' => $tunggakan,
            '{jumlah_bulan}' => (string) $n,
            '{total}' => Rupiah::format($n * $nominal),
            '{koperasi}' => (string) Setting::get('nama_koperasi'),
        ]);
    }

    public static function render(Installment $inst, string $status): string
    {
        $tpl = (string) (Setting::get('wa_template') ?: self::TEMPLATE_DEFAULT);
        $loan = $inst->loan;
        $m = $loan->member;

        return strtr($tpl, [
            '{nama}' => $m->nama,
            '{no_anggota}' => $m->no_anggota,
            '{status}' => $status,
            '{no_pinjaman}' => (string) $loan->no_pinjaman,
            '{angsuran_ke}' => (string) $inst->angsuran_ke,
            '{tenor}' => (string) $loan->tenor,
            '{jumlah}' => Rupiah::format($inst->jumlah()),
            '{jatuh_tempo}' => tgl($inst->jatuh_tempo, 'd F Y'),
            '{sisa_tagihan}' => Rupiah::format($loan->sisaTagihan()),
            '{koperasi}' => (string) Setting::get('nama_koperasi'),
        ]);
    }
}
