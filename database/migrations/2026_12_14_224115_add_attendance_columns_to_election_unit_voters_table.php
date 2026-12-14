<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_unit_voters', function (Blueprint $table) {
            $table->boolean('is_present')
                ->default(false)
                ->after('voting_mode');
            $table->timestamp('attended_at')
                ->nullable()
                ->after('is_present');
            $table->foreignId('attended_by_user_id')
                ->nullable()
                ->after('attended_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('election_unit_voters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('attended_by_user_id');
            $table->dropColumn(['is_present', 'attended_at']);
        });
    }
};