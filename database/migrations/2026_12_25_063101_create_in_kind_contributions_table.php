<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('in_kind_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_plan_id')
                ->constrained('budget_plans')
                ->cascadeOnDelete();
            $table->foreignId('budget_position_id')
                ->constrained('budget_positions')
                ->cascadeOnDelete();
            $table->foreignId('budget_position_item_id')
                ->constrained('budget_position_items')
                ->restrictOnDelete();

            $table->string('donor_name', 150);
            $table->string('donor_unit_code', 32)->nullable();
            $table->string('contribution_type', 32)->default('direct_payment'); // direct_payment | goods | loan_valuation
            $table->string('reference_code', 120)->nullable(); // nomor token PLN, no. struk PDAM, dll.
            $table->unsignedBigInteger('estimated_amount');
            $table->date('paid_at');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['budget_plan_id', 'budget_position_item_id'], 'ikc_plan_item_idx');
            $table->index(['budget_position_id', 'paid_at'], 'ikc_pos_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('in_kind_contributions');
    }
};