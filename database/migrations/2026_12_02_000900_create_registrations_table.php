<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengajuan pendaftaran anggota dari halaman publik /daftar
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 12)->unique();            // untuk cek status oleh pendaftar
            $table->string('nama');
            $table->string('nik', 20)->nullable();
            $table->string('blok', 20);
            $table->string('no_rumah', 20);
            $table->string('no_hp', 20)->index();            // sudah dinormalisasi 08xxxxxxxxxx
            $table->string('alamat', 500)->nullable();
            $table->text('catatan')->nullable();
            $table->string('status', 10)->default('menunggu')->index(); // menunggu | diterima | ditolak
            $table->text('alasan_tolak')->nullable();
            $table->unsignedBigInteger('member_id')->nullable(); // anggota yang dibuat saat diterima
            $table->unsignedBigInteger('diproses_oleh')->nullable();
            $table->timestamp('diproses_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
