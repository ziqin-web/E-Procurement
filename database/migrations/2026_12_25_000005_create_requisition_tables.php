<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 03. Purchase Requisition (PR)
        Schema::create('purchase_requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();          // PR-2026-0001
            $table->foreignId('division_id')->index();
            $table->foreignId('requester_id')->index();
            $table->foreignId('plan_id')->nullable()->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->date('needed_at')->nullable();
            $table->decimal('estimated_total', 20, 2)->default(0);
            $table->enum('status', ['draft', 'pending_approval', 'approved', 'rejected', 'revision', 'converted', 'cancelled'])
                ->default('draft')->index();
            $table->foreignId('approval_id')->nullable();
            $table->foreignId('budget_source_id')->nullable();
            $table->string('converted_type', 20)->nullable(); // RFQ, TENDER, PO
            $table->bigInteger('converted_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('cancelled_by')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pr_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pr_id')->constrained('purchase_requisitions')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable();
            $table->string('name');
            $table->text('specification')->nullable();
            $table->decimal('quantity', 12, 2)->default(1);
            $table->string('unit', 30)->default('unit');
            $table->decimal('estimated_price', 18, 2)->default(0);
            $table->decimal('estimated_total', 20, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('pr_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pr_id')->constrained('purchase_requisitions')->cascadeOnDelete();
            $table->string('title');
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->foreignId('uploaded_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pr_documents');
        Schema::dropIfExists('pr_items');
        Schema::dropIfExists('purchase_requisitions');
    }
};
