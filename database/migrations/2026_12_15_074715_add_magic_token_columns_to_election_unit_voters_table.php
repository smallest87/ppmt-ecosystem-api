<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_unit_voters', function (Blueprint $table) {
            $table->string('magic_token_hash', 64)
                ->nullable()
                ->unique()
                ->after('token_expires_at');
            $table->timestamp('magic_token_expires_at')
                ->nullable()
                ->after('magic_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('election_unit_voters', function (Blueprint $table) {
            $table->dropUnique(['magic_token_hash']);
            $table->dropColumn([
                'magic_token_hash',
                'magic_token_expires_at',
            ]);
        });
    }
};