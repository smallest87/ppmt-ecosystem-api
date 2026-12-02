<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_reference_positions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 150);
            $table->string('purpose', 500)->nullable();
            $table->unsignedBigInteger('suggested_amount')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('budget_reference_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_reference_position_id')
                ->constrained('budget_reference_positions')
                ->cascadeOnDelete();
            $table->string('item_code', 60)->nullable();
            $table->string('name', 150);
            $table->string('note', 255)->nullable();
            $table->unsignedBigInteger('suggested_amount')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_reference_items');
        Schema::dropIfExists('budget_reference_positions');
    }
};