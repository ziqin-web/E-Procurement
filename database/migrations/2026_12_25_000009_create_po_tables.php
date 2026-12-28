<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 10. Purchase Order
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();          // PO-2026-0001
            $table->foreignId('vendor_id')->index();
            $table->foreignId('division_id')->index();
            $table->foreignId('pr_id')->nullable();
            $table->foreignId('rfq_id')->nullable();
            $table->foreignId('tender_id')->nullable();
            $table->foreignId('contract_id')->nullable()->index();
            $table->foreignId('plan_id')->nullable();
            $table->string('subject');
            $table->text('description')->nullable();
            $table->date('issue_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('delivery_place')->nullable();
            $table->string('payment_terms')->nullable();
            $table->decimal('subtotal', 20, 2)->default(0);
            $table->decimal('discount', 20, 2)->default(0);
            $table->decimal('tax_rate', 6, 2)->default(11);  // PPN %
            $table->decimal('tax_amount', 20, 2)->default(0);
            $table->decimal('grand_total', 20, 2)->default(0);
            $table->enum('status', [
                'draft', 'pending_approval', 'approved', 'sent', 'acknowledged',
                'partially_received', 'received', 'completed', 'revised', 'cancelled',
            ])->default('draft')->index();
            $table->foreignId('approval_id')->nullable();
            $table->foreignId('parent_po_id')->nullable();   // revisi PO
            $table->foreignId('created_by')->nullable();
            $table->foreignId('cancelled_by')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('po_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable();
            $table->string('name');
            $table->text('specification')->nullable();
            $table->decimal('quantity', 12, 2)->default(1);
            $table->string('unit', 30)->default('unit');
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('discount', 18, 2)->default(0);
            $table->decimal('tax_rate', 6, 2)->default(11);
            $table->decimal('total_price', 20, 2)->default(0);
            $table->decimal('received_qty', 12, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Riwayat revisi PO
        Schema::create('po_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->string('revision_no');
            $table->text('reason');
            $table->json('changes')->nullable();
            $table->foreignId('revised_by');
            $table->timestamps();
        });

        // Pengiriman PO ke vendor (log)
        Schema::create('po_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->enum('channel', ['email', 'portal', 'print'])->default('email');
            $table->string('sent_to')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('sent_by')->nullable();
            $table->timestamp('sent_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_dispatches');
        Schema::dropIfExists('po_revisions');
        Schema::dropIfExists('po_items');
        Schema::dropIfExists('purchase_orders');
    }
};
