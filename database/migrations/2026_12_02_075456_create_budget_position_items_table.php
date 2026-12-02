<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_position_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_position_id')->constrained('budget_positions')->cascadeOnDelete();
            $table->string('item_code', 60)->nullable(); // Contoh: 'listrik_masjid', 'pdam_masjid', 'listrik_pju'
            $table->string('name');
            $table->string('note')->nullable();
            $table->unsignedBigInteger('amount')->nullable(); // Nominal disiapkan / diisi
            $table->unsignedBigInteger('suggested_amount')->nullable(); // Saran referensi periode lalu
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_position_items');
    }
};