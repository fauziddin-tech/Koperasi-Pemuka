<?php

namespace Database\Seeders;

use App\Models\CashEntry;
use App\Models\Member;
use App\Models\Saving;
use App\Models\Setting;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk mencoba aplikasi (JANGAN dijalankan di server produksi).
 * Login: admin / password123, bendahara / password123, anggota: 081234567801 / PIN 482916
 */
class DemoSeeder extends Seeder
{
    public function run(LoanService $loans): void
    {
        $admin = User::create(['name' => 'Ketua Koperasi', 'username' => 'admin', 'role' => 'admin', 'password' => 'password123']);
        User::create(['name' => 'Ibu Bendahara', 'username' => 'bendahara', 'role' => 'bendahara', 'password' => 'password123']);

        $warga = [
            ['Ahmad Fauzi', 'A', '1', '081234567801'], ['Siti Rahmawati', 'A', '5', '081234567802'],
            ['Budi Santoso', 'B', '2', '081234567803'], ['Dewi Lestari', 'B', '7', '081234567804'],
            ['Rudi Hartono', 'C', '3', '081234567805'], ['Nur Aisyah', 'C', '9', '081234567806'],
        ];
        $mulai = today()->subMonths(5)->startOfMonth();
        foreach ($warga as $i => [$nama, $blok, $no, $hp]) {
            $m = Member::create([
                'no_anggota' => Member::nomorBerikutnya(), 'nama' => $nama, 'blok' => $blok, 'no_rumah' => $no,
                'no_hp' => $hp, 'tanggal_masuk' => $mulai, 'status' => 'aktif',
            ]);
            if ($i === 0) {
                $u = User::create(['name' => $nama, 'username' => '081234567801', 'role' => 'anggota', 'password' => '482916']);
                $m->update(['user_id' => $u->id]);
            }
            Saving::create(['member_id' => $m->id, 'jenis' => 'pokok', 'tipe' => 'setor', 'jumlah' => (int) Setting::get('simpanan_pokok'), 'tanggal' => $mulai, 'created_by' => $admin->id]);
            for ($b = 0; $b < 5; $b++) {
                $tgl = $mulai->copy()->addMonths($b)->addDays(4);
                Saving::create(['member_id' => $m->id, 'jenis' => 'wajib', 'tipe' => 'setor', 'jumlah' => (int) Setting::get('simpanan_wajib'),
                    'tanggal' => $tgl, 'periode' => $tgl->format('Y-m'), 'created_by' => $admin->id]);
            }
            if ($i % 2 === 0) {
                Saving::create(['member_id' => $m->id, 'jenis' => 'sukarela', 'tipe' => 'setor', 'jumlah' => 250000 * ($i + 1), 'tanggal' => $mulai->copy()->addDays(10), 'created_by' => $admin->id]);
            }
        }

        $m1 = Member::where('no_anggota', 'KP-0001')->first();
        $loan = $m1->loans()->create(['pokok' => 2000000, 'bunga_persen' => 1.5, 'tenor' => 10, 'biaya_admin' => 20000,
            'tujuan' => 'Biaya sekolah anak', 'status' => 'pengajuan', 'tanggal_pengajuan' => $mulai->copy()->addMonth()]);
        $loans->setujui($loan, $mulai->copy()->addMonth()->toDateString(), $admin->id);
        $loans->bayar($loan->fresh(), 2, $mulai->copy()->addMonths(3)->toDateString(), 0, $admin->id);

        $m3 = Member::where('no_anggota', 'KP-0003')->first();
        $m3->loans()->create(['pokok' => 1500000, 'bunga_persen' => 1.5, 'tenor' => 6, 'biaya_admin' => 15000,
            'tujuan' => 'Renovasi dapur', 'status' => 'pengajuan', 'tanggal_pengajuan' => today()]);

        \App\Models\Asset::create(['kode' => 'INV-0001', 'nama' => 'Lemari arsip besi 4 laci', 'kategori' => 'furnitur', 'jumlah' => 1, 'satuan' => 'unit',
            'tanggal_perolehan' => $mulai, 'harga_perolehan' => 2400000, 'sumber' => 'beli', 'umur_bulan' => 48, 'lokasi' => 'Pos RW', 'created_by' => $admin->id]);
        \App\Models\Asset::create(['kode' => 'INV-0002', 'nama' => 'Brankas uang', 'kategori' => 'peralatan', 'jumlah' => 1, 'satuan' => 'unit',
            'tanggal_perolehan' => $mulai, 'harga_perolehan' => 1500000, 'sumber' => 'hibah', 'umur_bulan' => 96, 'lokasi' => 'Rumah Bendahara', 'created_by' => $admin->id]);
        CashEntry::create(['tipe' => 'keluar', 'kategori' => 'biaya_operasional', 'jumlah' => 75000, 'tanggal' => $mulai->copy()->addDays(2), 'keterangan' => 'Buku kas & ATK', 'created_by' => $admin->id]);
    }
}
