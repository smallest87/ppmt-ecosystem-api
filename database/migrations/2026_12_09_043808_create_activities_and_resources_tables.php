<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('activity_type', 32)->default('event'); // event, program, routine, ad_hoc
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 32)->default('planned'); // planned, active, completed, cancelled

            // Siap dikaitkan ke notulensi rapat jika ada
            $table->foreignId('meeting_minute_id')
                ->nullable()
                ->constrained('meeting_minutes')
                ->nullOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['activity_type', 'status']);
        });

        Schema::create('activity_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')
                ->nullable()
                ->constrained('activities')
                ->cascadeOnDelete();

            // Disiapkan nullable untuk Langkah 2 (Tim & Task List) tanpa perlu ubah skema
            $table->unsignedBigInteger('team_id')->nullable()->index();
            $table->unsignedBigInteger('task_id')->nullable()->index();

            $table->string('name');
            $table->string('resource_category', 32)->default('equipment'); // consumable, equipment, facility, document_print, other
            $table->string('acquisition_type', 32)->default('loan'); // donation, loan, rental, purchase, internal_asset

            $table->decimal('quantity', 10, 2)->nullable();
            $table->string('unit', 32)->nullable(); // kardus, unit, set, paket, porsi

            $table->string('status', 32)->default('planned'); // planned, confirmed, received, in_use, returned, consumed, cancelled

            // Sumber penyedia: warga terdaftar (users) atau pihak/fasum eksternal (source_name)
            $table->foreignId('source_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('source_name')->nullable();
            $table->string('source_contact', 64)->nullable();

            // Pelacakan pengembalian khusus item pinjaman/sewa
            $table->dateTime('due_return_at')->nullable();
            $table->dateTime('returned_at')->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['activity_id', 'status']);
            $table->index(['resource_category', 'acquisition_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_resources');
        Schema::dropIfExists('activities');
    }
};