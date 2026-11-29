<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('resident_profiles', 'claimed_at')) {
            Schema::table('resident_profiles', function (Blueprint $table) {
                $table->timestamp('claimed_at')->nullable()->after('is_verified');
            });
        }

        // Backfill: tandai akun eksisting yang sudah diklaim (bukan slot bawaan pre-seeded)
        $users = DB::table('users')
            ->join('resident_profiles', 'users.id', '=', 'resident_profiles.user_id')
            ->select('users.id', 'users.name', 'users.password', 'users.created_at')
            ->get();

        foreach ($users as $u) {
            $trimmedName = trim((string) $u->name);
            $isPlaceholderName = preg_match('/^(Warga|Keluarga|Anggota)\s+/i', $trimmedName) === 1;
            $isDefaultPassword = Hash::check('ppmt12345', (string) $u->password);

            if (! $isPlaceholderName && ! $isDefaultPassword) {
                DB::table('resident_profiles')
                    ->where('user_id', $u->id)
                    ->whereNull('claimed_at')
                    ->update(['claimed_at' => $u->created_at ?? now()]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('resident_profiles', 'claimed_at')) {
            Schema::table('resident_profiles', function (Blueprint $table) {
                $table->dropColumn('claimed_at');
            });
        }
    }
};