<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 11. Contract Management
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();          // KTR-2026-0001
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('vendor_id')->index();
            $table->foreignId('division_id')->index();
            $table->foreignId('pr_id')->nullable();
            $table->foreignId('rfq_id')->nullable();
            $table->foreignId('tender_id')->nullable();
            $table->enum('contract_type', ['new', 'extension', 'addendum'])->default('new');
            $table->decimal('value', 20, 2)->default(0);
            $table->decimal('used_value', 20, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable()->index();
            $table->string('payment_terms')->nullable();
            $table->decimal('retention_rate', 5, 2)->default(0); // uang jaminan %
            $table->enum('status', ['draft', 'active', 'expired', 'terminated', 'extended', 'cancelled'])
                ->default('draft')->index();
            $table->decimal('progress', 5, 2)->default(0);
            $table->string('document_path')->nullable();
            $table->string('pic_user_id')->nullable();        // penanggung jawab internal
            $table->text('obligations')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->text('termination_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('contract_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->string('title');
            $table->enum('doc_type', ['contract', 'addendum', 'amendment', 'other'])->default('other');
            $table->string('file_path');
            $table->foreignId('uploaded_by')->nullable();
            $table->timestamps();
        });

        // Addendum kontrak
        Schema::create('contract_addenda', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->string('addendum_no', 20);
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('value_change', 20, 2)->default(0);   // +/- nilai kontrak
            $table->date('date_change')->nullable();              // perpanjangan masa
            $table->decimal('new_value', 20, 2)->default(0);
            $table->date('new_end_date')->nullable();
            $table->string('document_path')->nullable();
            $table->enum('status', ['draft', 'active', 'approved', 'rejected'])->default('draft');
            $table->foreignId('approved_by')->nullable();
            $table->timestamps();
        });

        // Termin pembayaran kontrak
        Schema::create('contract_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('amount', 20, 2)->default(0);
            $table->decimal('percentage', 6, 2)->default(0);
            $table->date('due_date')->nullable()->index();
            $table->enum('status', ['pending', 'ready', 'invoiced', 'paid', 'overdue', 'cancelled'])
                ->default('pending')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // Progres / laporan progres kontrak
        Schema::create('contract_progress_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->decimal('progress', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->foreignId('reported_by')->nullable();
            $table->date('reported_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_progress_logs');
        Schema::dropIfExists('contract_milestones');
        Schema::dropIfExists('contract_addenda');
        Schema::dropIfExists('contract_documents');
        Schema::dropIfExists('contracts');
    }
};
