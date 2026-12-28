<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 02. Procurement Planning — rencana pengadaan tahunan
        Schema::create('procurement_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->unsignedSmallInteger('year');
            $table->foreignId('division_id')->index();
            $table->foreignId('category_id')->nullable()->index();
            $table->foreignId('budget_source_id')->nullable()->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('estimated_amount', 20, 2)->default(0);
            $table->decimal('realized_amount', 20, 2)->default(0);
            $table->date('schedule_date')->nullable();       // jadwal pengadaan
            $table->date('schedule_end')->nullable();
            $table->enum('procurement_method', ['rfq', 'tender', 'direct'])->default('rfq');
            $table->enum('status', ['draft', 'active', 'in_progress', 'completed', 'closed', 'cancelled'])
                ->default('draft')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Rincian rencana pengadaan
        Schema::create('plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('procurement_plans')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable();        // link ke master barang
            $table->string('name');
            $table->text('specification')->nullable();
            $table->decimal('quantity', 12, 2)->default(1);
            $table->string('unit', 30)->default('unit');
            $table->decimal('estimated_price', 18, 2)->default(0);
            $table->decimal('estimated_total', 20, 2)->default(0);
            $table->date('schedule_date')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Monitoring realisasi anggaran per plan
        Schema::create('plan_budget_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('procurement_plans')->cascadeOnDelete();
            $table->string('ref_type', 30);   // PR, PO, INVOICE
            $table->bigInteger('ref_id');
            $table->decimal('amount', 20, 2)->default(0);
            $table->enum('direction', ['commit', 'realize', 'release'])->default('commit');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['ref_type', 'ref_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_budget_logs');
        Schema::dropIfExists('plan_items');
        Schema::dropIfExists('procurement_plans');
    }
};
