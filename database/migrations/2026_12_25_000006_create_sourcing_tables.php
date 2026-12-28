<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 07. E-Sourcing & RFQ
        Schema::create('rfqs', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();          // RFQ-2026-0001
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('division_id')->index();
            $table->foreignId('category_id')->nullable()->index();
            $table->foreignId('plan_id')->nullable();
            $table->foreignId('pr_id')->nullable()->index();
            $table->decimal('budget_amount', 20, 2)->default(0);
            $table->string('location')->nullable();
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('close_at')->nullable()->index();
            $table->timestamp('clarification_open_at')->nullable();
            $table->enum('selection_method', ['lowest_price', 'best_value', 'evaluation'])->default('lowest_price');
            $table->enum('status', ['draft', 'published', 'closed', 'under_evaluation', 'awarded', 'cancelled'])
                ->default('draft')->index();
            $table->foreignId('awarded_vendor_id')->nullable();
            $table->decimal('awarded_amount', 20, 2)->nullable();
            $table->text('award_notes')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rfq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable();
            $table->string('name');
            $table->text('specification')->nullable();
            $table->decimal('quantity', 12, 2)->default(1);
            $table->string('unit', 30)->default('unit');
            $table->decimal('target_price', 18, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Undangan vendor per RFQ
        Schema::create('rfq_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->timestamp('invited_at')->useCurrent();
            $table->enum('status', ['invited', 'declined', 'submitted', 'no_bid'])->default('invited');
            $table->string('access_token', 64)->nullable()->unique();
            $table->text('decline_reason')->nullable();
            $table->timestamps();
            $table->unique(['rfq_id', 'vendor_id']);
        });

        // Penawaran vendor (terkunci sampai close_at)
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_amount', 20, 2)->default(0);
            $table->decimal('discount', 20, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('document_path')->nullable();
            $table->string('valid_until')->nullable();
            $table->boolean('is_locked')->default(true);       // penguncian penawaran
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('opened_at')->nullable();       // dibuka setelah batas waktu
            $table->timestamp('revised_at')->nullable();
            $table->enum('status', ['draft', 'submitted', 'shortlisted', 'winner', 'lost', 'withdrawn'])
                ->default('draft')->index();
            $table->decimal('score', 8, 2)->nullable();
            $table->unsignedSmallInteger('rank')->nullable();
            $table->timestamps();
            $table->unique(['rfq_id', 'vendor_id']);
        });

        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->foreignId('rfq_item_id')->nullable();
            $table->string('name');
            $table->decimal('quantity', 12, 2)->default(1);
            $table->string('unit', 30)->default('unit');
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('total_price', 20, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Klarifikasi & negosiasi (baik RFQ maupun tender)
        Schema::create('clarifications', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 20);  // RFQ, TENDER
            $table->bigInteger('subject_id');
            $table->foreignId('vendor_id')->nullable();
            $table->string('question');
            $table->text('answer')->nullable();
            $table->foreignId('asked_by')->nullable();
            $table->foreignId('answered_by')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clarifications');
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('rfq_vendors');
        Schema::dropIfExists('rfq_items');
        Schema::dropIfExists('rfqs');
    }
};
