<?php

namespace App\Http\Controllers;

use App\Models\Installment;
use App\Models\Saving;
use App\Support\MemberCard;
use App\Support\SlipCode;
use App\Support\Terbilang;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Cetak slip / bukti transaksi (A5 atau printer thermal 58/80 mm) + verifikasi QR. */
class SlipController extends Controller
{
    private function ukuran(Request $request): string
    {
        return in_array($request->query('ukuran'), ['a5', '58', '80'], true) ? $request->query('ukuran') : 'a5';
    }

    private function bolehLihat(Request $request, int $memberId): void
    {
        $u = $request->user();
        abort_unless($u->isPengurus() || $u->member?->id === $memberId, 403);
    }

    public function simpanan(Request $request, Saving $saving)
    {
        $saving->load(['member', 'petugas', 'kas']);
        $this->bolehLihat($request, $saving->member_id);

        return view('slip.print', $this->dataSimpanan($saving) + ['ukuran' => $this->ukuran($request)]);
    }

    public function angsuran(Request $request)
    {
        $items = $this->angsuranDariIds((array) $request->query('ids', []));
        abort_if($items->isEmpty(), 404);
        $this->bolehLihat($request, $items->first()->loan->member_id);

        return view('slip.print', $this->dataAngsuran($items) + ['ukuran' => $this->ukuran($request)]);
    }

    public function verifikasi(string $kode)
    {
        $r = SlipCode::resolve($kode);
        $data = null;
        if ($r && $r['jenis'] === 'simpanan' && ($s = Saving::with(['member', 'petugas', 'kas'])->find($r['ids'][0]))) {
            $data = $this->dataSimpanan($s);
        } elseif ($r && $r['jenis'] === 'angsuran') {
            $items = $this->angsuranDariIds($r['ids']);
            if ($items->count() === count($r['ids'])) {
                $data = $this->dataAngsuran($items);
            }
        }

        return response()->view('slip.verifikasi', ['d' => $data], $data ? 200 : 404);
    }

    /** Angsuran yang sudah dibayar, dari satu pinjaman yang sama. */
    private function angsuranDariIds(array $ids): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $items = Installment::with(['loan.member', 'loan.installments', 'kas'])->whereIn('id', array_slice($ids, 0, 60))
            ->whereNotNull('tanggal_bayar')->orderBy('angsuran_ke')->get();

        return $items->pluck('loan_id')->unique()->count() === 1 ? $items : collect();
    }

    private function dataSimpanan(Saving $s): array
    {
        $m = $s->member;
        // Saldo jenis simpanan ini setelah transaksi (berdasarkan urutan tanggal lalu id)
        $setelah = fn ($q) => $q->where('member_id', $m->id)->where(fn ($w) => $w->whereDate('tanggal', '<', $s->tanggal)
            ->orWhere(fn ($x) => $x->whereDate('tanggal', $s->tanggal)->where('id', '<=', $s->id)));
        $saldoJenis = (int) $setelah(Saving::query()->where('jenis', $s->jenis))
            ->selectRaw("SUM(CASE WHEN tipe = 'setor' THEN jumlah ELSE 0 END) - SUM(CASE WHEN tipe = 'tarik' THEN jumlah ELSE 0 END) AS v")->value('v');
        $saldoTotal = (int) $setelah(Saving::query())
            ->selectRaw("SUM(CASE WHEN tipe = 'setor' THEN jumlah ELSE 0 END) - SUM(CASE WHEN tipe = 'tarik' THEN jumlah ELSE 0 END) AS v")->value('v');

        $kode = SlipCode::simpanan($s->id);

        return [
            'judul' => $s->tipe === 'setor' ? 'BUKTI SETORAN SIMPANAN' : 'BUKTI PENARIKAN SIMPANAN',
            'nomor' => ($s->tipe === 'setor' ? 'ST' : 'TR').'-'.$s->tanggal->format('Ymd').'-'.str_pad((string) $s->id, 5, '0', STR_PAD_LEFT),
            'tanggal' => $s->tanggal,
            'dicatat' => $s->created_at,
            'member' => $m,
            'rincian' => [[$s->jenisLabel().($s->periode ? ' ('.tgl($s->periode.'-01', 'F Y').')' : ''), $s->jumlah]],
            'total' => $s->jumlah,
            'terbilang' => Terbilang::rupiah($s->jumlah),
            'saldo' => [['Saldo '.$s->jenisLabel(), $saldoJenis], ['Total simpanan', $saldoTotal]],
            'keterangan' => $s->keterangan,
            'akun' => $s->kas?->label() ?? 'Kas Tunai',
            'petugas' => $s->petugas?->name,
            'ttd_kiri' => $s->tipe === 'setor' ? 'Penyetor' : 'Penerima',
            'kode' => $kode,
            'qr' => MemberCard::qrSvg(route('slip.verifikasi', $kode), 160),
        ];
    }

    private function dataAngsuran(Collection $items): array
    {
        $loan = $items->first()->loan;
        $m = $loan->member;
        $terakhir = $items->max('angsuran_ke');
        $sisa = (int) $loan->installments->where('angsuran_ke', '>', $terakhir)->sum(fn ($i) => $i->pokok + $i->bunga);
        $sisaKali = $loan->installments->where('angsuran_ke', '>', $terakhir)->count();
        $rincian = [];
        foreach ($items as $i) {
            $rincian[] = ["Angsuran ke-{$i->angsuran_ke}/{$loan->tenor} · pokok", $i->pokok];
            $rincian[] = ["Angsuran ke-{$i->angsuran_ke}/{$loan->tenor} · jasa (bunga)", $i->bunga];
            if ($i->denda) {
                $rincian[] = ['Denda keterlambatan', $i->denda];
            }
        }
        $total = (int) $items->sum(fn ($i) => $i->pokok + $i->bunga + $i->denda);
        $first = $items->first();
        $kode = SlipCode::angsuran($items->pluck('id')->all());

        return [
            'judul' => 'BUKTI PEMBAYARAN ANGSURAN',
            'nomor' => 'AG-'.$first->tanggal_bayar->format('Ymd').'-'.str_pad((string) $first->id, 5, '0', STR_PAD_LEFT),
            'tanggal' => $first->tanggal_bayar,
            'dicatat' => $first->updated_at,
            'member' => $m,
            'pinjaman' => $loan,
            'rincian' => $rincian,
            'total' => $total,
            'terbilang' => Terbilang::rupiah($total),
            'saldo' => [['Sisa tagihan', $sisa], ['Sisa angsuran', $sisaKali.' kali'], ['Status pinjaman', $sisaKali === 0 ? 'LUNAS' : 'Berjalan']],
            'keterangan' => $first->payment_confirmation_id ? 'Pembayaran via transfer (konfirmasi #'.$first->payment_confirmation_id.')' : null,
            'akun' => $first->kas?->label() ?? 'Kas Tunai',
            'petugas' => \App\Models\User::find($first->diterima_oleh)?->name,
            'ttd_kiri' => 'Penyetor',
            'kode' => $kode,
            'qr' => MemberCard::qrSvg(route('slip.verifikasi', $kode), 160),
        ];
    }
}
