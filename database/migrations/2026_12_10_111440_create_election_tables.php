<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('elections', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->enum('status', ['draft', 'open', 'closed'])->default('draft');
            $table->boolean('allow_online')->default(true);
            $table->timestamps();
        });

        Schema::create('election_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('name', 150);
            $table->string('photo_path')->nullable();
            $table->text('vision_mission')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['election_id', 'number']);
        });

        Schema::create('election_unit_voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('voter_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('access_token_hash')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->boolean('has_voted')->default(false);
            $table->timestamp('voted_at')->nullable();
            $table->foreignId('voted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['election_id', 'unit_id']);
            $table->index(['election_id', 'voter_user_id']);
        });

        Schema::create('election_ballots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('election_candidates')->cascadeOnDelete();
            $table->string('channel', 30)->default('online');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['election_id', 'candidate_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_ballots');
        Schema::dropIfExists('election_unit_voters');
        Schema::dropIfExists('election_candidates');
        Schema::dropIfExists('elections');
    }
};