<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resident_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('resident_profiles', 'birth_date')) {
                $table->date('birth_date')->nullable()->after('gender');
                $table->index('birth_date', 'resident_profiles_birth_date_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('resident_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('resident_profiles', 'birth_date')) {
                $table->dropIndex('resident_profiles_birth_date_idx');
                $table->dropColumn('birth_date');
            }
        });
    }
};