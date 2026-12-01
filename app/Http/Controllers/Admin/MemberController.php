<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\Saving;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status', 'aktif');

        $members = Member::query()
            ->when($status !== 'semua', fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('nama', 'like', "%{$q}%")->orWhere('no_anggota', 'like', "%{$q}%")
                ->orWhere('blok', 'like', "%{$q}%")->orWhere('no_hp', 'like', "%{$q}%")))
            ->orderBy('blok')->orderBy('no_rumah')->orderBy('nama')
            ->paginate(25)->withQueryString();

        return view('admin.members.index', compact('members', 'q', 'status'));
    }

    public function create()
    {
        return view('admin.members.form', [
            'member' => new Member(['no_anggota' => Member::nomorBerikutnya(), 'tanggal_masuk' => today()]),
            'pokok' => (int) Setting::get('simpanan_pokok'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $buatAkun = $request->boolean('buat_akun');
        $bayarPokok = $request->boolean('bayar_pokok');

        [$member, $password] = DB::transaction(function () use ($data, $buatAkun, $bayarPokok, $request) {
            $member = Member::create($data + ['status' => 'aktif']);
            $password = $buatAkun ? $this->buatAkun($member) : null;
            if ($bayarPokok && ($pokok = (int) Setting::get('simpanan_pokok')) > 0) {
                Saving::create([
                    'member_id' => $member->id, 'jenis' => 'pokok', 'tipe' => 'setor', 'jumlah' => $pokok,
                    'tanggal' => $data['tanggal_masuk'], 'keterangan' => 'Simpanan pokok saat pendaftaran',
                    'created_by' => $request->user()->id,
                ]);
            }
            ActivityLog::catat('anggota.tambah', "Anggota {$member->no_anggota} {$member->nama} ditambahkan");

            return [$member, $password];
        });

        return redirect()->route('admin.members.show', $member)
            ->with('success', 'Anggota berhasil ditambahkan.')
            ->with('akun_baru', $password ? ['username' => $member->user->username, 'password' => $password] : null);
    }

    public function show(Member $member)
    {
        $member->load(['user', 'loans' => fn ($q) => $q->latest()->with('installments')]);

        return view('admin.members.show', [
            'member' => $member,
            'saldo' => $member->saldoSimpanan(),
            'riwayat' => $member->savings()->latest('tanggal')->latest('id')->limit(50)->get(),
        ]);
    }

    public function edit(Member $member)
    {
        return view('admin.members.form', ['member' => $member, 'pokok' => null]);
    }

    public function update(Request $request, Member $member)
    {
        $member->update($this->validated($request, $member));
        $member->user?->update(['name' => $member->nama]);
        ActivityLog::catat('anggota.ubah', "Data anggota {$member->no_anggota} diubah");

        return redirect()->route('admin.members.show', $member)->with('success', 'Data anggota disimpan.');
    }

    /** Buat akun login portal, atau reset password jika sudah ada. */
    public function akun(Member $member)
    {
        $password = $this->buatAkun($member);
        ActivityLog::catat('anggota.akun', "Akun portal {$member->no_anggota} dibuat/direset");

        return back()->with('success', 'Akun portal anggota siap.')
            ->with('akun_baru', ['username' => $member->fresh()->user->username, 'password' => $password]);
    }

    public function keluar(Request $request, Member $member)
    {
        if ($member->loans()->whereIn('status', ['aktif', 'pengajuan'])->exists()) {
            return back()->with('error', 'Anggota masih memiliki pinjaman berjalan / pengajuan.');
        }
        $member->update(['status' => 'keluar', 'tanggal_keluar' => today()]);
        $member->user?->update(['is_active' => false]);
        ActivityLog::catat('anggota.keluar', "Anggota {$member->no_anggota} keluar");

        return back()->with('success', 'Anggota ditandai keluar. Silakan proses penarikan simpanan pokok & wajib di menu Simpanan.');
    }

    private function buatAkun(Member $member): string
    {
        $password = Str::lower(Str::random(4)).random_int(1000, 9999);
        if ($member->user) {
            $member->user->update(['password' => $password, 'is_active' => $member->status === 'aktif']);
        } else {
            $user = User::create([
                'name' => $member->nama,
                'username' => Str::lower($member->no_anggota),
                'role' => 'anggota',
                'password' => $password,
            ]);
            $member->update(['user_id' => $user->id]);
            $member->setRelation('user', $user);
        }

        return $password;
    }

    private function validated(Request $request, ?Member $member = null): array
    {
        return $request->validate([
            'no_anggota' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('members')->ignore($member)],
            'nama' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'digits_between:8,20'],
            'blok' => ['nullable', 'string', 'max:20'],
            'no_rumah' => ['nullable', 'string', 'max:20'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'tanggal_masuk' => ['required', 'date'],
        ]);
    }
}
