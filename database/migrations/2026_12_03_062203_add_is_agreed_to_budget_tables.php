<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_positions', function (Blueprint $table) {
            $table->boolean('is_agreed')->default(false)->after('suggested_amount');
        });

        Schema::table('budget_position_items', function (Blueprint $table) {
            $table->boolean('is_agreed')->default(false)->after('suggested_amount');
        });
    }

    public function down(): void
    {
        Schema::table('budget_position_items', function (Blueprint $table) {
            $table->dropColumn('is_agreed');
        });

        Schema::table('budget_positions', function (Blueprint $table) {
            $table->dropColumn('is_agreed');
        });
    }
};