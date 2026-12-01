<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Support\MemberCard;
use Illuminate\Http\Request;

class CardController extends Controller
{
    /** Lembar cetak kartu (pengurus): anggota terpilih, atau semua sesuai filter. */
    public function print(Request $request)
    {
        $ids = array_filter(array_map('intval', (array) $request->query('ids', [])));
        $status = $request->query('status', 'aktif');
        $q = trim((string) $request->query('q'));

        $members = Member::query()
            ->when($ids, fn ($w) => $w->whereIn('id', $ids))
            ->when(! $ids && $status !== 'semua', fn ($w) => $w->where('status', $status))
            ->when(! $ids && $q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('nama', 'like', "%{$q}%")->orWhere('no_anggota', 'like', "%{$q}%")
                ->orWhere('blok', 'like', "%{$q}%")->orWhere('no_hp', 'like', "%{$q}%")))
            ->orderBy('blok')->orderBy('no_rumah')->orderBy('nama')
            ->limit(500)->get();

        if ($members->isEmpty()) {
            return redirect()->route('admin.members.index')->with('error', 'Tidak ada anggota untuk dicetak.');
        }
        ActivityLog::catat('kartu.cetak', 'Cetak kartu '.$members->count().' anggota');

        return view('kartu.print', [
            'cards' => $this->cards($members),
            'back' => url()->previous() !== url()->current() ? url()->previous() : route('admin.members.index'),
        ]);
    }

    /** Kartu digital milik anggota sendiri (portal). */
    public function mine(Request $request)
    {
        $member = $request->user()->member;
        abort_unless($member, 403, 'Akun ini belum terhubung dengan data anggota.');

        return view('kartu.mine', ['card' => $this->cards(collect([$member]))[0]]);
    }

    /** Halaman publik hasil pindai QR. */
    public function verify(string $kode)
    {
        $member = MemberCard::resolve($kode);

        return response()->view('kartu.verifikasi', ['member' => $member], $member ? 200 : 404);
    }

    private function cards($members): array
    {
        return $members->map(fn (Member $m) => [
            'member' => $m,
            'qr' => MemberCard::qrSvg(MemberCard::verifyUrl($m)),
        ])->all();
    }
}
