<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // Path relatif di storage/app/private, mis. "foto/12-ab12cd34.jpg"
            $table->string('foto_path')->nullable()->after('alamat');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('foto_path');
        });
    }
};
