<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_unit_voters', function (Blueprint $table) {
            $table->string('voting_mode', 20)
                ->default('onsite')
                ->after('voter_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('election_unit_voters', function (Blueprint $table) {
            $table->dropColumn('voting_mode');
        });
    }
};