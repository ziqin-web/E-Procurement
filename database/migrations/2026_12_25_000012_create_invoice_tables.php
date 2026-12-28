<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 13. Invoice Management + three-way matching
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();          // INV-2026-0001 (registrasi tagihan)
            $table->string('vendor_invoice_no', 50)->index();
            $table->foreignId('vendor_id')->index();
            $table->foreignId('po_id')->nullable()->index();
            $table->foreignId('contract_id')->nullable()->index();
            $table->foreignId('receipt_id')->nullable()->index();
            $table->string('title');
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable()->index();
            $table->decimal('subtotal', 20, 2)->default(0);
            $table->decimal('tax_rate', 6, 2)->default(11);
            $table->decimal('tax_amount', 20, 2)->default(0);
            $table->decimal('withholding', 20, 2)->default(0); // pph potongan
            $table->decimal('total_amount', 20, 2)->default(0);
            $table->decimal('paid_amount', 20, 2)->default(0);
            $table->enum('status', [
                'submitted', 'document_check', 'matched', 'approved', 'rejected',
                'partially_paid', 'paid', 'cancelled',
            ])->default('submitted')->index();
            // hasil three-way matching
            $table->boolean('match_po')->nullable();
            $table->boolean('match_receipt')->nullable();
            $table->boolean('match_price')->nullable();
            $table->decimal('match_variance', 20, 2)->default(0);
            $table->text('match_notes')->nullable();
            $table->foreignId('submitted_by')->nullable();    // vendor
            $table->foreignId('verified_by')->nullable();     // finance
            $table->foreignId('approved_by')->nullable();
            $table->string('payment_proof_path')->nullable();
            $table->date('paid_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Rincian tagihan
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('quantity', 12, 2)->default(1);
            $table->string('unit', 30)->default('unit');
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('total_price', 20, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Pembayaran (bisa termin)
        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->decimal('amount', 20, 2)->default(0);
            $table->date('paid_at')->nullable();
            $table->string('method', 30)->nullable();         // transfer, giro, cash
            $table->string('reference')->nullable();          // no ref bank
            $table->string('proof_path')->nullable();         // bukti pembayaran
            $table->foreignId('recorded_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
