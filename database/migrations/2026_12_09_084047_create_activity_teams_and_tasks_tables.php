<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')
                ->constrained('activities')
                ->cascadeOnDelete();

            $table->string('name'); // Contoh: Tim Logistik & Konsumsi, Tim Perlengkapan
            $table->text('scope_notes')->nullable();

            $table->foreignId('lead_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('lead_name')->nullable(); // Fallback jika koordinator belum punya akun / ditulis bebas

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['activity_id', 'name']);
        });

        Schema::create('activity_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')
                ->constrained('activities')
                ->cascadeOnDelete();

            $table->foreignId('team_id')
                ->nullable()
                ->constrained('activity_teams')
                ->nullOnDelete();

            $table->string('title'); // Contoh: Konfirmasi sound system mushola, Jemput tenda Mas Imam
            $table->text('description')->nullable();
            $table->string('priority', 16)->default('normal'); // low, normal, high, urgent
            $table->string('status', 24)->default('todo'); // todo, in_progress, done, cancelled

            $table->dateTime('due_at')->nullable();
            $table->dateTime('completed_at')->nullable();

            $table->foreignId('assigned_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('assigned_name')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['activity_id', 'status']);
            $table->index(['team_id', 'status']);
            $table->index('due_at');
        });

        Schema::table('activity_resources', function (Blueprint $table) {
            $table->foreign('team_id')
                ->references('id')
                ->on('activity_teams')
                ->nullOnDelete();

            $table->foreign('task_id')
                ->references('id')
                ->on('activity_tasks')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('activity_resources', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
            $table->dropForeign(['task_id']);
        });

        Schema::dropIfExists('activity_tasks');
        Schema::dropIfExists('activity_teams');
    }
};