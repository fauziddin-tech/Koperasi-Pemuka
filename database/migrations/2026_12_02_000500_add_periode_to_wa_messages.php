<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wa_messages', function (Blueprint $table) {
            $table->string('periode', 7)->nullable()->after('jenis'); // YYYY-MM, untuk pengingat simpanan wajib
            $table->index(['jenis', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::table('wa_messages', function (Blueprint $table) {
            $table->dropIndex(['jenis', 'periode']);
            $table->dropColumn('periode');
        });
    }
};
