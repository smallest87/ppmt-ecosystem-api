<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_wallets', function (Blueprint $table) {
            $table->id();
            $table->string('unit_code', 24)->unique(); // misal: A-12A, C-19, C-21
            $table->string('block_code', 8); // A | B | C | D
            $table->bigInteger('available_balance')->default(0);
            $table->bigInteger('pending_balance')->default(0);
            $table->bigInteger('locked_balance')->default(0);
            $table->timestamps();

            $table->index('block_code', 'unit_wallets_block_idx');
        });

        Schema::create('unit_wallet_settlement_batches', function (Blueprint $table) {
            $table->id();
            $table->string('period_month', 7); // YYYY-MM
            $table->string('block_code', 8); // A | B | C | D
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('expected_amount')->default(0);
            $table->unsignedBigInteger('submitted_amount')->default(0);
            $table->string('proof_reference', 120)->nullable();
            $table->string('status', 32)->default('draft'); // draft | submitted | verified | rejected
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['period_month', 'block_code', 'status'], 'uw_batch_period_block_idx');
        });

        Schema::create('unit_wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_wallet_id')->constrained('unit_wallets')->cascadeOnDelete();
            $table->string('unit_code', 24);
            $table->string('block_code', 8);
            $table->string('period_month', 7)->nullable(); // YYYY-MM

            // topup_collection | dues_allocation | withdrawal_request | withdrawal_settled | adjustment_reversal
            $table->string('entry_type', 32);
            $table->unsignedBigInteger('amount');

            // Jejak akuntabilitas: "dulu dibayar siapa?" (tanpa dokumen KTP/KK)
            $table->string('payer_name', 150)->nullable();
            $table->string('payer_role', 40)->nullable(); // penghuni | keluarga | penyewa | titipan | pengurus

            // door_to_door | block_coordinator | treasurer_direct | transfer | wallet_internal
            $table->string('collection_channel', 32)->default('block_coordinator');
            $table->foreignId('collected_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('collected_at')->nullable();

            // pending_resident | confirmed | assisted_confirmed | disputed
            $table->string('confirmation_status', 32)->default('pending_resident');
            $table->foreignId('confirmed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();

            // held_by_block | submitted | settled | reversed
            $table->string('settlement_status', 32)->default('held_by_block');
            $table->foreignId('settlement_batch_id')
                ->nullable()
                ->constrained('unit_wallet_settlement_batches')
                ->nullOnDelete();

            // Tautan opsional ke Pos Pendapatan & Buku Besar (diisi saat alokasi/verifikasi)
            $table->foreignId('budget_position_id')->nullable()->constrained('budget_positions')->nullOnDelete();
            $table->foreignId('budget_position_item_id')->nullable()->constrained('budget_position_items')->nullOnDelete();
            $table->foreignId('ledger_entry_id')->nullable()->constrained('ledger_entries')->nullOnDelete();

            $table->foreignId('parent_transaction_id')
                ->nullable()
                ->constrained('unit_wallet_transactions')
                ->nullOnDelete();

            $table->string('reference_code', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['unit_code', 'period_month'], 'uwt_unit_period_idx');
            $table->index(['block_code', 'settlement_status'], 'uwt_block_settle_idx');
            $table->index('confirmation_status', 'uwt_confirm_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_wallet_transactions');
        Schema::dropIfExists('unit_wallet_settlement_batches');
        Schema::dropIfExists('unit_wallets');
    }
};