<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'regulation_audit_logs',
            'regulation_acknowledgements',
            'regulation_amendment_votes',
            'regulation_amendments',
            'regulation_comments',
            'regulation_discussions',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        $hasUnits = Schema::hasTable('units');

        Schema::create('regulation_discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regulation_id')->constrained('regulations')->cascadeOnDelete();
            $table->foreignId('regulation_version_id')->constrained('regulation_versions')->cascadeOnDelete();
            $table->string('target_path', 120)->nullable()->index(); // mis. BAB.I.PASAL.1.AYAT.1 atau GENERAL
            $table->string('visibility', 24)->default('residents')->index(); // pengurus_only, residents
            $table->string('title', 180)->nullable();
            $table->string('status', 24)->default('open')->index(); // open, resolved, deferred
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('regulation_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_id')->constrained('regulation_discussions')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('regulation_comments')->nullOnDelete();
            $table->foreignId('author_id')->constrained('users');
            $table->text('body');
            $table->string('stance', 24)->nullable()->index(); // support, question, objection, suggestion
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_hidden')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('regulation_amendments', function (Blueprint $table) use ($hasUnits) {
            $table->id();
            $table->foreignId('regulation_id')->constrained('regulations')->cascadeOnDelete();
            $table->foreignId('regulation_version_id')->constrained('regulation_versions')->cascadeOnDelete();
            $table->string('target_path', 120)->index();
            $table->foreignId('proposed_by')->constrained('users');

            if ($hasUnits) {
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            } else {
                $table->unsignedBigInteger('unit_id')->nullable()->index();
            }

            $table->string('change_type', 24); // edit, insert, delete, clarification
            $table->text('original_text')->nullable();
            $table->text('proposed_text');
            $table->text('rationale');
            $table->string('status', 24)->default('pending')->index(); // pending, accepted, partial, rejected, adopted_in_meeting
            $table->text('reviewer_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('merged_version_id')->nullable()->constrained('regulation_versions')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('regulation_amendment_votes', function (Blueprint $table) use ($hasUnits) {
            $table->id();
            $table->foreignId('amendment_id')->constrained('regulation_amendments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            if ($hasUnits) {
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            } else {
                $table->unsignedBigInteger('unit_id')->nullable()->index();
            }

            $table->string('vote', 16); // endorse, neutral, oppose
            $table->timestamps();

            $table->unique(['amendment_id', 'user_id']);
        });

        Schema::create('regulation_acknowledgements', function (Blueprint $table) use ($hasUnits) {
            $table->id();
            $table->foreignId('regulation_version_id')->constrained('regulation_versions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            if ($hasUnits) {
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            } else {
                $table->unsignedBigInteger('unit_id')->nullable()->index();
            }

            $table->string('ack_type', 32); // read_draft, endorsed_draft, acknowledged_active
            $table->timestamp('acknowledged_at');
            $table->timestamps();

            $table->unique(
                ['regulation_version_id', 'user_id', 'ack_type'],
                'reg_ack_ver_user_type_uniq'
            );
        });

        Schema::create('regulation_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regulation_id')->constrained('regulations')->cascadeOnDelete();
            $table->foreignId('regulation_version_id')->nullable()->constrained('regulation_versions')->nullOnDelete();
            $table->foreignId('actor_id')->constrained('users');
            $table->string('action', 48)->index();
            $table->json('meta_json')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'regulation_audit_logs',
            'regulation_acknowledgements',
            'regulation_amendment_votes',
            'regulation_amendments',
            'regulation_comments',
            'regulation_discussions',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }
};