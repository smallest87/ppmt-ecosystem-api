<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_plan_id')->constrained('budget_plans')->cascadeOnDelete();
            $table->string('reference_code', 60)->nullable()->index(); // Contoh: 'ref_operasional'
            $table->string('name');
            $table->text('purpose')->nullable();
            $table->string('origin', 30)->default('manual'); // 'reference_previous' | 'resident_input' | 'board_proposal' | 'manual'
            $table->string('initial_source')->nullable();
            $table->unsignedBigInteger('pagu_amount')->nullable(); // Nullable saat baru masuk & belum diisi
            $table->unsignedBigInteger('suggested_amount')->nullable();
            $table->unsignedBigInteger('budget_user_id')->nullable()->index(); // Pengguna/penanggung jawab pos
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_positions');
    }
};