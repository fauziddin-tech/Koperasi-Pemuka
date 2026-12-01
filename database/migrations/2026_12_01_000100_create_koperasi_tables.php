<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seluruh nominal uang disimpan dalam rupiah bulat (BIGINT), tanpa desimal,
 * supaya perhitungan tidak terkena pembulatan floating point.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('no_anggota', 20)->unique();
            $table->string('nama');
            $table->string('nik', 20)->nullable();
            $table->string('blok', 20)->nullable();
            $table->string('no_rumah', 20)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->date('tanggal_masuk');
            $table->date('tanggal_keluar')->nullable();
            $table->string('status', 10)->default('aktif')->index(); // aktif | keluar
            $table->timestamps();
        });

        Schema::create('savings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->string('jenis', 10);   // pokok | wajib | sukarela
            $table->string('tipe', 10);    // setor | tarik
            $table->unsignedBigInteger('jumlah');
            $table->date('tanggal')->index();
            $table->string('periode', 7)->nullable(); // YYYY-MM, khusus simpanan wajib
            $table->string('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['member_id', 'jenis']);
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->string('no_pinjaman', 30)->nullable()->unique();
            $table->unsignedBigInteger('pokok');
            $table->decimal('bunga_persen', 5, 2); // per bulan, metode flat
            $table->unsignedSmallInteger('tenor'); // bulan
            $table->unsignedBigInteger('biaya_admin')->default(0);
            $table->string('tujuan')->nullable();
            $table->string('status', 12)->default('pengajuan')->index(); // pengajuan | aktif | lunas | ditolak
            $table->date('tanggal_pengajuan');
            $table->date('tanggal_cair')->nullable();
            $table->date('tanggal_lunas')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('angsuran_ke');
            $table->date('jatuh_tempo')->index();
            $table->unsignedBigInteger('pokok');
            $table->unsignedBigInteger('bunga');
            $table->unsignedBigInteger('denda')->default(0);
            $table->date('tanggal_bayar')->nullable();
            $table->foreignId('diterima_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['loan_id', 'angsuran_ke']);
        });

        Schema::create('cash_entries', function (Blueprint $table) {
            $table->id();
            $table->string('tipe', 10);     // masuk | keluar
            $table->string('kategori', 40); // pendapatan_lain | biaya_operasional | modal | pembagian_shu | lainnya
            $table->unsignedBigInteger('jumlah');
            $table->date('tanggal')->index();
            $table->string('keterangan');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('shu_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->bigInteger('pendapatan');
            $table->bigInteger('biaya');
            $table->bigInteger('shu_bersih');
            $table->decimal('persen_jasa_modal', 5, 2);
            $table->decimal('persen_jasa_usaha', 5, 2);
            $table->decimal('persen_cadangan', 5, 2);
            $table->decimal('persen_lainnya', 5, 2);
            $table->bigInteger('total_jasa_modal');
            $table->bigInteger('total_jasa_usaha');
            $table->string('status', 10)->default('draft'); // draft | final
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('shu_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shu_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('saldo_simpanan');
            $table->unsignedBigInteger('bunga_dibayar');
            $table->unsignedBigInteger('jasa_modal');
            $table->unsignedBigInteger('jasa_usaha');
            $table->unsignedBigInteger('total');
            $table->timestamps();
            $table->unique(['shu_period_id', 'member_id']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aksi', 60);
            $table->string('keterangan');
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'shu_allocations', 'shu_periods', 'cash_entries', 'installments', 'loans', 'savings', 'members', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
