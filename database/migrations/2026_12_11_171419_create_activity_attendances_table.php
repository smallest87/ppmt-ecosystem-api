<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('activity_teams')->nullOnDelete();
            $table->unsignedBigInteger('user_id')->nullable()->index();

            $table->string('attendee_name');
            $table->string('block_info')->nullable();
            $table->string('status', 20)->default('present'); // present, permission, sick, absent
            $table->timestamp('checked_in_at')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();

            $table->timestamps();

            $table->index(['activity_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_attendances');
    }
};