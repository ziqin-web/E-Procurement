<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 12. Goods & Service Receipt (BAST)
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();          // BAST-2026-0001
            $table->foreignId('po_id')->nullable()->index();
            $table->foreignId('contract_id')->nullable()->index();
            $table->string('title');
            $table->enum('receipt_type', ['goods', 'service'])->default('goods');
            $table->enum('receipt_mode', ['partial', 'full'])->default('full');
            $table->date('received_at')->nullable();
            $table->foreignId('received_by')->nullable();
            $table->foreignId('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->enum('status', ['draft', 'submitted', 'verified', 'rejected', 'completed'])
                ->default('draft')->index();
            $table->text('notes')->nullable();
            $table->text('discrepancy_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('bast_path')->nullable();         // dokumen BAST
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('receipts')->cascadeOnDelete();
            $table->foreignId('po_item_id')->nullable();
            $table->string('name');
            $table->decimal('ordered_qty', 12, 2)->default(0);
            $table->decimal('received_qty', 12, 2)->default(0);
            $table->decimal('accepted_qty', 12, 2)->default(0);
            $table->decimal('rejected_qty', 12, 2)->default(0);
            $table->string('unit', 30)->default('unit');
            $table->enum('condition', ['good', 'damaged', 'incomplete', 'not_applicable'])->default('good');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Ketidaksesuaian & retur
        Schema::create('receipt_discrepancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('receipts')->cascadeOnDelete();
            $table->enum('type', ['shortage', 'damage', 'quality', 'wrong_item', 'late'])->default('shortage');
            $table->text('description');
            $table->decimal('quantity', 12, 2)->default(0);
            $table->enum('action', ['none', 'return', 'replacement', 'discount', 'reject'])->default('none');
            $table->text('resolution')->nullable();
            $table->enum('status', ['open', 'resolved', 'cancelled'])->default('open');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // Dokumentasi penerimaan (foto, dsb)
        Schema::create('receipt_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('receipts')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('file_path');
            $table->foreignId('uploaded_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_attachments');
        Schema::dropIfExists('receipt_discrepancies');
        Schema::dropIfExists('receipt_items');
        Schema::dropIfExists('receipts');
    }
};
