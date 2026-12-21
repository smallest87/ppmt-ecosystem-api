<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('budget_plans', 'opening_balance_mode')) {
                $table->string('opening_balance_mode', 20)->default('auto')->after('status');
            }
            if (! Schema::hasColumn('budget_plans', 'opening_balance_manual')) {
                $table->bigInteger('opening_balance_manual')->nullable()->after('opening_balance_mode');
            }
            if (! Schema::hasColumn('budget_plans', 'opening_balance_note')) {
                $table->text('opening_balance_note')->nullable()->after('opening_balance_manual');
            }
            if (! Schema::hasColumn('budget_plans', 'opening_balance_updated_by')) {
                $table->foreignId('opening_balance_updated_by')
                    ->nullable()
                    ->after('opening_balance_note')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('budget_plans', 'opening_balance_updated_at')) {
                $table->timestamp('opening_balance_updated_at')->nullable()->after('opening_balance_updated_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('budget_plans', function (Blueprint $table) {
            if (Schema::hasColumn('budget_plans', 'opening_balance_updated_by')) {
                $table->dropConstrainedForeignId('opening_balance_updated_by');
            }
            foreach ([
                'opening_balance_mode',
                'opening_balance_manual',
                'opening_balance_note',
                'opening_balance_updated_at',
            ] as $col) {
                if (Schema::hasColumn('budget_plans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};