<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pemisahan saldo Kas Tunai dan rekening Bank.
 * Kolom kas_account_id NULL pada transaksi lama = Kas Tunai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kas_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->string('jenis', 10)->default('bank');        // tunai | bank
            $table->string('bank', 40)->nullable();
            $table->string('nomor', 30)->nullable();
            $table->string('atas_nama', 80)->nullable();
            $table->boolean('tampil_transfer')->default(true);  // ditampilkan ke anggota untuk bayar via transfer
            $table->boolean('aktif')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('kas_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dari_id')->constrained('kas_accounts')->restrictOnDelete();
            $table->foreignId('ke_id')->constrained('kas_accounts')->restrictOnDelete();
            $table->unsignedBigInteger('jumlah');
            $table->date('tanggal')->index();
            $table->string('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Sengaja tanpa foreign key constraint: di SQLite, menambah FK ke tabel lama memicu rebuild tabel
        // yang bisa menghapus data turunan secara berantai. Akun kas tidak pernah dihapus (hanya dinonaktifkan).
        foreach (['savings', 'cash_entries', 'installments', 'loans'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->unsignedBigInteger('kas_account_id')->nullable()->index();
            });
        }
        Schema::table('assets', function (Blueprint $table) {
            $table->unsignedBigInteger('kas_beli_id')->nullable()->index();
            $table->unsignedBigInteger('kas_jual_id')->nullable()->index();
        });

        // Akun bawaan + pindahkan rekening dari Pengaturan
        $now = now();
        DB::table('kas_accounts')->insert(['nama' => 'Kas Tunai', 'jenis' => 'tunai', 'tampil_transfer' => false, 'aktif' => true, 'urutan' => 0, 'created_at' => $now, 'updated_at' => $now]);
        $rek = json_decode((string) DB::table('settings')->where('key', 'rekening')->value('value'), true);
        $bankPertama = null;
        foreach (is_array($rek) ? $rek : [] as $i => $r) {
            if (empty($r['bank']) || empty($r['nomor'])) {
                continue;
            }
            $id = DB::table('kas_accounts')->insertGetId([
                'nama' => trim($r['bank'].' '.$r['nomor']), 'jenis' => 'bank', 'bank' => $r['bank'], 'nomor' => $r['nomor'],
                'atas_nama' => $r['nama'] ?? null, 'tampil_transfer' => true, 'aktif' => true, 'urutan' => $i + 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $bankPertama ??= $id;
        }
        if ($bankPertama) {
            DB::table('installments')->where('metode', 'transfer')->update(['kas_account_id' => $bankPertama]);
        }
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropIndex(['kas_beli_id']);
            $table->dropIndex(['kas_jual_id']);
            $table->dropColumn(['kas_beli_id', 'kas_jual_id']);
        });
        foreach (['savings', 'cash_entries', 'installments', 'loans'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropIndex(['kas_account_id']);
                $table->dropColumn('kas_account_id');
            });
        }
        Schema::dropIfExists('kas_transfers');
        Schema::dropIfExists('kas_accounts');
    }
};
