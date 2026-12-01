<?php

use App\Services\MemberAccountService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ubah username akun anggota yang sudah ada menjadi No. HP (08xxxxxxxxxx) bila tersedia & unik.
 * Password lama tetap berlaku sampai PIN direset oleh pengurus atau diganti anggota.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('members')->join('users', 'users.id', '=', 'members.user_id')
            ->where('users.role', 'anggota')->select('users.id as uid', 'members.no_hp')->orderBy('members.id')->get();
        foreach ($rows as $r) {
            $phone = MemberAccountService::canonicalPhone($r->no_hp);
            if ($phone && ! DB::table('users')->where('username', $phone)->where('id', '!=', $r->uid)->exists()) {
                DB::table('users')->where('id', $r->uid)->update(['username' => $phone]);
            }
        }
    }

    public function down(): void
    {
        $rows = DB::table('members')->join('users', 'users.id', '=', 'members.user_id')
            ->where('users.role', 'anggota')->select('users.id as uid', 'members.no_anggota')->get();
        foreach ($rows as $r) {
            DB::table('users')->where('id', $r->uid)->update(['username' => strtolower($r->no_anggota)]);
        }
    }
};
