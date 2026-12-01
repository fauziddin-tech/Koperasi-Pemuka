<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('installment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('jenis', 20)->index();     // h-3, h-0, telat, uji
            $table->string('no_hp', 20);
            $table->text('pesan');
            $table->string('provider', 15);
            $table->string('status', 10)->index();    // terkirim | gagal | uji
            $table->text('respons')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['installment_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_messages');
    }
};
