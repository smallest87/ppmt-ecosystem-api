<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            if (! Schema::hasColumn('ledger_entries', 'reference_code')) {
                $table->string('reference_code', 80)->nullable()->after('amount');
            }
            if (! Schema::hasColumn('ledger_entries', 'cash_category')) {
                $table->string('cash_category', 150)->nullable()->after('reference_code');
            }
            if (! Schema::hasColumn('ledger_entries', 'mandate_holder')) {
                $table->string('mandate_holder', 150)->nullable()->after('cash_category');
            }
            if (! Schema::hasColumn('ledger_entries', 'proof_status')) {
                $table->string('proof_status', 32)->default('verified')->after('mandate_holder');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            foreach (['reference_code', 'cash_category', 'mandate_holder', 'proof_status'] as $col) {
                if (Schema::hasColumn('ledger_entries', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};