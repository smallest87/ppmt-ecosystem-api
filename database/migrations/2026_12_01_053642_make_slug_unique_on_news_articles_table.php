<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news_articles', function (Blueprint $table) {
            $table->dropUnique('news_unique_date_slug');
            $table->unique('slug', 'news_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::table('news_articles', function (Blueprint $table) {
            $table->dropUnique('news_slug_unique');
            $table->unique(['published_date', 'slug'], 'news_unique_date_slug');
        });
    }
};