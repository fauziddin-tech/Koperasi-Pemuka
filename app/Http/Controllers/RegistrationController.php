<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Models\Setting;
use App\Services\MemberAccountService;
use App\Services\RegistrationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Halaman publik pengajuan pendaftaran anggota dan cek status. */
class RegistrationController extends Controller
{
    public function create()
    {
        return view('daftar.form', ['buka' => $this->buka()]);
    }

    public function store(Request $request, RegistrationService $svc)
    {
        abort_unless($this->buka(), 403, 'Pendaftaran online sedang ditutup.');

        // Honeypot: bot biasanya mengisi semua kolom; manusia tidak melihat kolom ini.
        if (filled($request->input('website'))) {
            return redirect()->route('daftar.create');
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:100'],
            'nik' => ['nullable', 'digits:16'],
            'blok' => ['required', 'string', 'max:20'],
            'no_rumah' => ['required', 'string', 'max:20'],
            'no_hp' => ['required', 'string', 'max:20', function ($attr, $val, $fail) {
                if (! MemberAccountService::canonicalPhone($val)) {
                    $fail('No. HP tidak valid. Contoh: 081234567890.');
                }
            }],
            'alamat' => ['nullable', 'string', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'setuju' => ['accepted'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nik.digits' => 'NIK harus 16 angka (sesuai KTP).',
            'blok.required' => 'Blok rumah wajib diisi.',
            'no_rumah.required' => 'Nomor rumah wajib diisi.',
            'no_hp.required' => 'No. HP / WhatsApp wajib diisi.',
            'setuju.accepted' => 'Centang persetujuan untuk melanjutkan.',
        ]);

        $hp = MemberAccountService::canonicalPhone($data['no_hp']);
        if ($alasan = $svc->cekDuplikat($hp, $data['nik'] ?? null)) {
            throw ValidationException::withMessages(['no_hp' => $alasan]);
        }

        $r = Registration::create([
            'kode' => Registration::kodeBaru(),
            'nama' => trim($data['nama']), 'nik' => $data['nik'] ?? null,
            'blok' => strtoupper(trim($data['blok'])), 'no_rumah' => trim($data['no_rumah']),
            'no_hp' => $hp, 'alamat' => $data['alamat'] ?? null, 'catatan' => $data['catatan'] ?? null,
            'ip' => $request->ip(),
        ]);

        // Tampilkan halaman selesai sekali; kode dibawa lewat session supaya tidak bisa ditebak dari URL.
        return redirect()->route('daftar.selesai')->with('pendaftaran_id', $r->id);
    }

    public function selesai(Request $request)
    {
        $r = Registration::find(session('pendaftaran_id'));
        if (! $r) {
            return redirect()->route('daftar.create');
        }
        $pesan = "Assalamualaikum, saya {$r->nama} ({$r->rumah()}) sudah mengirim pendaftaran anggota online dengan kode {$r->kode}. Mohon diproses. Terima kasih.";

        return view('daftar.selesai', [
            'r' => $r,
            'pokok' => (int) Setting::get('simpanan_pokok'),
            'waPengurus' => wa_link((string) Setting::get('no_wa_koperasi'), $pesan),
        ]);
    }

    /** Cek status: perlu kode + No. HP agar data orang lain tidak bisa dilihat. */
    public function status(Request $request)
    {
        $hasil = null;
        if ($request->filled('kode')) {
            $request->validate(['kode' => ['required', 'string', 'max:12'], 'no_hp' => ['required', 'string', 'max:20']]);
            $hasil = Registration::with('member')->where('kode', strtoupper(trim((string) $request->query('kode'))))
                ->where('no_hp', MemberAccountService::canonicalPhone($request->query('no_hp')) ?? '-')->first();
            $hasil ??= false;
        }

        return view('daftar.status', ['hasil' => $hasil]);
    }

    private function buka(): bool
    {
        return (bool) (int) Setting::get('pendaftaran_online');
    }
}
