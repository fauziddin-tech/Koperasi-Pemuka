<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->string('jenis', 15)->default('angsuran');
            $table->unsignedSmallInteger('jumlah_angsuran');
            $table->unsignedBigInteger('jumlah_tagihan');   // total angsuran yang dipilih saat konfirmasi
            $table->unsignedBigInteger('jumlah_transfer');
            $table->date('tanggal_transfer');
            $table->string('rekening_tujuan');
            $table->string('bank_pengirim', 60);
            $table->string('nama_pengirim', 100);
            $table->text('catatan')->nullable();
            $table->string('bukti_path');
            $table->string('status', 10)->default('menunggu')->index(); // menunggu | diterima | ditolak
            $table->text('alasan_tolak')->nullable();
            $table->unsignedBigInteger('denda')->default(0);
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_at')->nullable();
            $table->timestamps();
        });

        Schema::table('installments', function (Blueprint $table) {
            $table->string('metode', 10)->nullable()->after('tanggal_bayar'); // tunai | transfer
            $table->foreignId('payment_confirmation_id')->nullable()->after('metode')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('installments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_confirmation_id');
            $table->dropColumn('metode');
        });
        Schema::dropIfExists('payment_confirmations');
    }
};
