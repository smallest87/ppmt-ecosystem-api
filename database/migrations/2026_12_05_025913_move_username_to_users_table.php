<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique()->after('name');
        });

        // Backfill username yang sudah tercatat di resident_profiles ke users
        $profiles = DB::table('resident_profiles')
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->select('user_id', 'username')
            ->get();

        foreach ($profiles as $profile) {
            DB::table('users')
                ->where('id', $profile->user_id)
                ->update(['username' => strtolower(trim((string) $profile->username))]);
        }

        Schema::table('resident_profiles', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }

    public function down(): void
    {
        Schema::table('resident_profiles', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique()->after('user_id');
        });

        $users = DB::table('users')
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->select('id', 'username')
            ->get();

        foreach ($users as $user) {
            DB::table('resident_profiles')
                ->where('user_id', $user->id)
                ->update(['username' => $user->username]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};