<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Registration;
use App\Models\Setting;
use App\Services\MemberAccountService;
use App\Services\RegistrationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class RegistrationController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'menunggu');
        $items = Registration::with('member')
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.registrations.index', compact('items', 'status'));
    }

    public function show(Registration $registration, RegistrationService $svc)
    {
        $r = $registration->load(['member', 'pemroses']);

        return view('admin.registrations.show', [
            'r' => $r,
            'duplikat' => $r->status === 'menunggu' ? $this->duplikat($r) : null,
            'serupa' => $r->status === 'menunggu' ? $svc->pengajuanSerupa($r) : collect(),
            'noAnggota' => Member::nomorBerikutnya(),
            'pokok' => (int) Setting::get('simpanan_pokok'),
        ]);
    }

    public function approve(Request $request, Registration $registration, RegistrationService $svc)
    {
        $data = $request->validate([
            'no_anggota' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('members')],
            'tanggal_masuk' => ['required', 'date'],
            'kas_account_id' => ['nullable', 'integer', Rule::exists('kas_accounts', 'id')->where('aktif', true)],
        ]);
        $data['buat_akun'] = $request->boolean('buat_akun');
        $data['bayar_pokok'] = $request->boolean('bayar_pokok');

        try {
            [$member, $pin] = $svc->terima($registration, $data, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $member->load('user');

        return redirect()->route('admin.members.show', $member)
            ->with('success', "Pendaftaran {$registration->kode} diterima. {$member->nama} kini anggota {$member->no_anggota}.")
            ->with('akun_baru', $pin ? [
                'username' => $member->user->username, 'password' => $pin,
                'wa' => wa_link($member->no_hp, MemberAccountService::pesanLogin($member, $pin)),
            ] : null);
    }

    public function reject(Request $request, Registration $registration, RegistrationService $svc)
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:300']], ['alasan.required' => 'Tuliskan alasan penolakan.']);
        try {
            $svc->tolak($registration, $data['alasan'], $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.registrations.show', $registration)->with('success', 'Pendaftaran ditolak. Kabari pendaftar lewat tombol WhatsApp.');
    }

    /** Anggota yang mungkin sama orangnya (No. HP / NIK / rumah sama) untuk diperiksa pengurus. */
    private function duplikat(Registration $r)
    {
        // No. HP dibandingkan setelah dinormalisasi (data lama bisa tersimpan "0812-3456-7890" atau "+62...")
        $samaHp = Member::whereNotNull('no_hp')->get()
            ->filter(fn (Member $m) => MemberAccountService::canonicalPhone($m->no_hp) === $r->no_hp);
        $lain = Member::query()
            ->where(fn ($q) => $q->when($r->nik, fn ($w) => $w->orWhere('nik', $r->nik))
                ->orWhere(fn ($w) => $w->where('blok', $r->blok)->where('no_rumah', $r->no_rumah)))
            ->limit(5)->get();

        return $samaHp->merge($lain)->unique('id')->take(5)->values();
    }
}
