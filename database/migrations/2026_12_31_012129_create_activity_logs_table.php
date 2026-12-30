<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('actor_role_snapshot', 100)->nullable();
            $table->string('kavling_code', 20)->nullable();

            $table->string('domain', 50); // contoh: keuangan, tata_tertib, kependudukan
            $table->string('action', 100); // contoh: budget.update, ledger.soft_delete, regulation.publish

            $table->string('subject_type', 150)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();

            $table->string('summary', 255);
            $table->string('ip_address', 45)->nullable();

            // Diisi eksplisit di ActivityLogger agar aman di SQLite
            $table->dateTime('created_at');

            $table->index(['domain', 'created_at']);
            $table->index(['actor_user_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};