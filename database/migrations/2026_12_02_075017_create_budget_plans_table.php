<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_plans', function (Blueprint $table) {
            $table->id();
            $table->string('period_month', 7); // Contoh: '2026-12'
            $table->string('title');
            $table->string('status', 20)->default('draft'); // 'draft' | 'established'
            $table->unsignedBigInteger('agenda_id')->nullable()->index();
            $table->unsignedBigInteger('meeting_minute_id')->nullable()->index();
            $table->unsignedBigInteger('tatib_id')->nullable()->index();
            $table->unsignedBigInteger('announcement_id')->nullable()->index();
            $table->timestamp('established_at')->nullable();
            $table->unsignedBigInteger('established_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_plans');
    }
};