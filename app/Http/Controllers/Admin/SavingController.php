<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\Saving;
use App\Models\Setting;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SavingController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->only(['jenis', 'tipe', 'dari', 'sampai', 'member_id']);
        $savings = Saving::with(['member', 'petugas'])
            ->when($f['jenis'] ?? null, fn ($q, $v) => $q->where('jenis', $v))
            ->when($f['tipe'] ?? null, fn ($q, $v) => $q->where('tipe', $v))
            ->when($f['member_id'] ?? null, fn ($q, $v) => $q->where('member_id', $v))
            ->when($f['dari'] ?? null, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
            ->when($f['sampai'] ?? null, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v))
            ->latest('tanggal')->latest('id')->paginate(30)->withQueryString();

        return view('admin.savings.index', ['savings' => $savings, 'f' => $f, 'members' => Member::orderBy('nama')->get(['id', 'nama', 'no_anggota'])]);
    }

    public function create(Request $request)
    {
        return view('admin.savings.create', [
            'members' => Member::aktif()->orderBy('nama')->get(),
            'semua' => Member::where('status', 'keluar')->orderBy('nama')->get(),
            'selected' => $request->query('member_id'),
            'tipe' => $request->query('tipe', 'setor'),
            'wajib' => (int) Setting::get('simpanan_wajib'),
            'pokok' => (int) Setting::get('simpanan_pokok'),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['jumlah' => Rupiah::parse($request->input('jumlah'))]);
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'jenis' => ['required', Rule::in(array_keys(Saving::JENIS))],
            'tipe' => ['required', Rule::in(array_keys(Saving::TIPE))],
            'jumlah' => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'periode' => ['nullable', 'date_format:Y-m'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'kas_account_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('kas_accounts', 'id')->where('aktif', true)],
        ]);
        $data['kas_account_id'] = $data['kas_account_id'] ?? \App\Models\KasAccount::tunaiId();

        $saving = DB::transaction(function () use ($data, $request) {
            $member = Member::lockForUpdate()->findOrFail($data['member_id']);
            if ($data['tipe'] === 'tarik') {
                if ($data['jenis'] !== 'sukarela' && $member->status !== 'keluar') {
                    throw ValidationException::withMessages(['jenis' => 'Simpanan pokok & wajib hanya bisa ditarik saat anggota keluar.']);
                }
                $saldo = $member->saldoSimpanan()[$data['jenis']];
                if ($data['jumlah'] > $saldo) {
                    throw ValidationException::withMessages(['jumlah' => 'Saldo tidak cukup. Saldo saat ini '.Rupiah::format($saldo).'.']);
                }
            } elseif ($member->status !== 'aktif') {
                throw ValidationException::withMessages(['member_id' => 'Anggota sudah keluar, tidak bisa menerima setoran.']);
            }
            if ($data['jenis'] !== 'wajib') {
                $data['periode'] = null;
            } elseif ($data['tipe'] === 'setor') {
                $data['periode'] ??= substr($data['tanggal'], 0, 7);
            }

            $saving = Saving::create($data + ['created_by' => $request->user()->id]);
            ActivityLog::catat('simpanan.'.$data['tipe'], "{$saving->jenisLabel()} {$member->nama} ".Rupiah::format($data['jumlah']));

            return $saving;
        });

        return redirect()->route('admin.members.show', $saving->member_id)
            ->with('success', 'Transaksi simpanan tersimpan.')
            ->with('bukti_saving', $saving->id);
    }

    /** Setor simpanan wajib untuk banyak anggota sekaligus (per periode bulan). */
    public function massal(Request $request)
    {
        $periode = $request->query('periode', today()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $periode)) {
            $periode = today()->format('Y-m');
        }
        $sudah = Saving::where('jenis', 'wajib')->where('tipe', 'setor')->where('periode', $periode)->pluck('member_id')->all();

        return view('admin.savings.massal', [
            'periode' => $periode,
            'members' => Member::aktif()->orderBy('blok')->orderBy('no_rumah')->orderBy('nama')->get(),
            'sudah' => array_flip($sudah),
            'wajib' => (int) Setting::get('simpanan_wajib'),
        ]);
    }

    public function storeMassal(Request $request)
    {
        $request->merge(['jumlah' => Rupiah::parse($request->input('jumlah'))]);
        $data = $request->validate([
            'periode' => ['required', 'date_format:Y-m'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jumlah' => ['required', 'integer', 'min:1000'],
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => ['integer', 'exists:members,id'],
            'kas_account_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('kas_accounts', 'id')->where('aktif', true)],
        ], ['member_ids.required' => 'Pilih minimal satu anggota.']);
        $kasId = $data['kas_account_id'] ?? \App\Models\KasAccount::tunaiId();

        $n = DB::transaction(function () use ($data, $request, $kasId) {
            $sudah = Saving::where('jenis', 'wajib')->where('tipe', 'setor')->where('periode', $data['periode'])->pluck('member_id')->all();
            $ids = Member::aktif()->whereIn('id', $data['member_ids'])->whereNotIn('id', $sudah)->pluck('id');
            foreach ($ids as $id) {
                Saving::create([
                    'member_id' => $id, 'jenis' => 'wajib', 'tipe' => 'setor', 'jumlah' => $data['jumlah'],
                    'tanggal' => $data['tanggal'], 'periode' => $data['periode'],
                    'keterangan' => 'Simpanan wajib '.$data['periode'], 'created_by' => $request->user()->id, 'kas_account_id' => $kasId,
                ]);
            }
            ActivityLog::catat('simpanan.massal', "Setor wajib massal {$data['periode']} untuk {$ids->count()} anggota");

            return $ids->count();
        });

        return redirect()->route('admin.savings.massal', ['periode' => $data['periode']])
            ->with('success', "Simpanan wajib {$data['periode']} tercatat untuk {$n} anggota.");
    }

    public function destroy(Saving $saving)
    {
        $member = $saving->member;
        if ($saving->tipe === 'setor') {
            $saldo = $member->saldoSimpanan()[$saving->jenis];
            if ($saldo - $saving->jumlah < 0) {
                return back()->with('error', 'Tidak bisa dihapus: saldo akan menjadi minus (sudah ada penarikan).');
            }
        }
        ActivityLog::catat('simpanan.hapus', "Hapus {$saving->jenisLabel()} ({$saving->tipe}) {$member->nama} ".Rupiah::format($saving->jumlah).' tgl '.$saving->tanggal->format('d/m/Y'));
        $saving->delete();

        return back()->with('success', 'Transaksi simpanan dihapus.');
    }
}
