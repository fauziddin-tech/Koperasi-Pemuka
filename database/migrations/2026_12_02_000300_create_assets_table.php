<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->string('kategori', 30)->index();
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('satuan', 20)->default('unit');
            $table->date('tanggal_perolehan')->index();
            $table->unsignedBigInteger('harga_perolehan');          // total, rupiah
            $table->string('sumber', 10)->default('beli');          // beli | hibah | awal
            $table->unsignedSmallInteger('umur_bulan')->default(0); // 0 = tidak disusutkan
            $table->unsignedBigInteger('nilai_residu')->default(0);
            $table->string('lokasi')->nullable();
            $table->string('kondisi', 15)->default('baik');         // baik | rusak_ringan | rusak_berat
            $table->string('status', 10)->default('aktif')->index(); // aktif | dilepas
            $table->date('tanggal_dilepas')->nullable();
            $table->string('cara_dilepas', 15)->nullable();         // dijual | rusak | hilang | dihibahkan
            $table->unsignedBigInteger('nilai_jual')->default(0);
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
