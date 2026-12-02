<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_plan_id')->nullable()->constrained('budget_plans')->nullOnDelete();
            $table->foreignId('budget_position_id')->nullable()->constrained('budget_positions')->nullOnDelete();
            $table->foreignId('budget_position_item_id')->nullable()->constrained('budget_position_items')->nullOnDelete();
            $table->string('type', 20); // 'expense' | 'income'
            $table->unsignedBigInteger('amount');
            $table->string('payment_method', 50)->nullable();
            $table->string('description');
            $table->dateTime('realized_at')->index(); // Waktu realisasi pembayaran / mutasi
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};