<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Setting;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        if ($user = $request->user()) {
            return redirect()->route($user->isPengurus() ? 'admin.dashboard' : 'anggota.dashboard');
        }

        $noWa = (string) Setting::get('no_wa_koperasi');

        return view('home', [
            'nama' => (string) Setting::get('nama_koperasi'),
            'alamat' => (string) Setting::get('alamat_koperasi'),
            'pokok' => (int) Setting::get('simpanan_pokok'),
            'wajib' => (int) Setting::get('simpanan_wajib'),
            'bunga' => (float) Setting::get('bunga_pinjaman'),
            'admin' => (float) Setting::get('biaya_admin_persen'),
            'maksPinjaman' => (int) Setting::get('maks_pinjaman'),
            'maksTenor' => (int) Setting::get('maks_tenor'),
            'anggota' => Member::aktif()->count(),
            'daftarOnline' => (bool) (int) Setting::get('pendaftaran_online'),
            'waDaftar' => wa_link($noWa, 'Assalamualaikum, saya ingin bergabung menjadi anggota '.Setting::get('nama_koperasi').'. Mohon info caranya. Terima kasih.'),
        ]);
    }
}
