<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('budget_positions', function (Blueprint $table) {
            $table->string('type', 20)->default('expense')->after('reference_code'); // income | expense
            $table->boolean('is_locked')->default(false)->after('is_agreed');
            $table->boolean('is_non_target')->default(false)->after('is_locked');
        });

        Schema::table('budget_position_items', function (Blueprint $table) {
            $table->boolean('is_locked')->default(false)->after('is_agreed');
            $table->boolean('is_non_target')->default(false)->after('is_locked');
        });

        Schema::table('budget_reference_positions', function (Blueprint $table) {
            $table->string('type', 20)->default('expense')->after('code'); // income | expense
        });
    }

    public function down(): void
    {
        Schema::table('budget_reference_positions', function (Blueprint $table) {
            $table->dropColumn('type');
        });

        Schema::table('budget_position_items', function (Blueprint $table) {
            $table->dropColumn(['is_locked', 'is_non_target']);
        });

        Schema::table('budget_positions', function (Blueprint $table) {
            $table->dropColumn(['type', 'is_locked', 'is_non_target']);
        });
    }
};