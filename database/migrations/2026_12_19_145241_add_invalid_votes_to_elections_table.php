<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('elections', function (Blueprint $table) {
            if (! Schema::hasColumn('elections', 'invalid_votes')) {
                $table->unsignedInteger('invalid_votes')
                    ->default(0)
                    ->after('allow_online');
            }
        });
    }

    public function down(): void
    {
        Schema::table('elections', function (Blueprint $table) {
            if (Schema::hasColumn('elections', 'invalid_votes')) {
                $table->dropColumn('invalid_votes');
            }
        });
    }
};