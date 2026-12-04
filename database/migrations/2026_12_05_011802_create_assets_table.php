<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_code', 50)->nullable()->unique();
            $table->string('name', 180);
            $table->string('ownership_type', 30)->index(); // mushola | paguyuban | fasum_psu
            $table->string('category', 60)->index(); // perlengkapan_ibadah, audio_elektronik, alat_kerja, bangunan_fasilitas, lainnya
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('estimated_value')->default(0); // Nilai taksiran / perolehan (Rp)
            $table->foreignId('custodian_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('custodian_name', 150)->nullable(); // Fallback isi manual bila belum terhubung akun user
            $table->date('recorded_at')->index();
            $table->string('condition_status', 30)->default('baik')->index(); // baik | perlu_perbaikan | rusak_berat | tidak_terpakai
            $table->string('acquisition_source', 40)->index(); // kotak_amal | bantuan_pengembang | kas_paguyuban | wakaf_hibah | iuran_khusus | lainnya
            $table->string('acquisition_detail', 255)->nullable();
            $table->string('location', 150)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ownership_type', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};