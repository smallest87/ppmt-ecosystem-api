<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('actor_name_snapshot', 150)->nullable()->after('actor_user_id');
            $table->text('before_json')->nullable()->after('summary');
            $table->text('after_json')->nullable()->after('before_json');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropColumn([
                'actor_name_snapshot',
                'before_json',
                'after_json',
            ]);
        });
    }
};