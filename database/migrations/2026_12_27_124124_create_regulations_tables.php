<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('regulations', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('code', 64)->nullable()->index();
            $table->string('title');
            $table->string('category', 40)->default('tata_tertib')->index(); // tata_tertib, sk_keamanan, lampiran_iuran, pedoman
            $table->string('scope', 40)->default('rt_05b')->index(); // rt_05b, paguyuban, fasum
            $table->text('summary')->nullable();
            $table->string('status', 32)->default('draft')->index(); // draft, in_review, public_consultation, deliberation, published, archived
            $table->unsignedBigInteger('current_version_id')->nullable()->index();
            $table->foreignId('parent_regulation_id')->nullable()->constrained('regulations')->nullOnDelete();
            $table->timestamp('consultation_opens_at')->nullable();
            $table->timestamp('consultation_closes_at')->nullable();
            $table->boolean('is_locked_for_discussion')->default(false);
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('regulation_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regulation_id')->constrained('regulations')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('version_label', 40);
            $table->string('status', 32)->default('draft')->index(); // draft, in_review, public_consultation, deliberation, published, superseded, archived
            $table->string('source_type', 32)->default('manual'); // manual, docx_import, amendment_merge
            $table->foreignId('parent_version_id')->nullable()->constrained('regulation_versions')->nullOnDelete();
            $table->json('content_json');
            $table->string('content_hash', 64)->nullable();
            $table->json('approval_quorum_meta')->nullable();

            if (Schema::hasTable('meeting_minutes')) {
                $table->foreignId('meeting_minute_id')->nullable()->constrained('meeting_minutes')->nullOnDelete();
            } else {
                $table->unsignedBigInteger('meeting_minute_id')->nullable()->index();
            }

            $table->timestamp('effective_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('changelog_note')->nullable();

            // Siap untuk fitur PDF fase berikutnya
            $table->string('pdf_disk', 32)->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('pdf_original_name')->nullable();
            $table->unsignedBigInteger('pdf_size_bytes')->nullable();
            $table->string('pdf_sha256', 64)->nullable();

            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->unique(['regulation_id', 'version_number']);
        });

        Schema::table('regulations', function (Blueprint $table) {
            $table->foreign('current_version_id')
                ->references('id')
                ->on('regulation_versions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('regulations')) {
            Schema::table('regulations', function (Blueprint $table) {
                $table->dropForeign(['current_version_id']);
            });
        }
        Schema::dropIfExists('regulation_versions');
        Schema::dropIfExists('regulations');
    }
};