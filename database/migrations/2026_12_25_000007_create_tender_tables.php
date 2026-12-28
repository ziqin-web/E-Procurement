<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 08. E-Tendering
        Schema::create('tenders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();          // TND-2026-0001
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('division_id')->index();
            $table->foreignId('category_id')->nullable()->index();
            $table->foreignId('plan_id')->nullable();
            $table->foreignId('pr_id')->nullable()->index();
            $table->enum('tender_type', ['open', 'limited'])->default('open');
            $table->decimal('estimated_budget', 20, 2)->default(0);
            $table->string('location')->nullable();
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('registration_close_at')->nullable();
            $table->timestamp('aanwijzing_at')->nullable();
            $table->timestamp('bid_close_at')->nullable()->index();  // batas penguncian penawaran
            $table->timestamp('bid_open_at')->nullable();            // pembukaan serentak
            $table->enum('status', [
                'draft', 'published', 'registration', 'aanwijzing', 'bidding',
                'opening', 'evaluation', 'awarded', 'closed', 'cancelled',
            ])->default('draft')->index();
            $table->foreignId('awarded_vendor_id')->nullable();
            $table->decimal('awarded_amount', 20, 2)->nullable();
            $table->text('award_notes')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tender_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained('tenders')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable();
            $table->string('name');
            $table->text('specification')->nullable();
            $table->decimal('quantity', 12, 2)->default(1);
            $table->string('unit', 30)->default('unit');
            $table->decimal('target_price', 18, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Dokumen tender (RKS, HPS, dsb)
        Schema::create('tender_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained('tenders')->cascadeOnDelete();
            $table->string('title');
            $table->enum('doc_type', ['rks', 'hps', 'contract', 'other'])->default('other');
            $table->string('file_path');
            $table->boolean('is_published')->default(true); // terlihat peserta
            $table->timestamps();
        });

        // Pendaftaran / peserta tender
        Schema::create('tender_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained('tenders')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->timestamp('registered_at')->useCurrent();
            $table->enum('status', ['registered', 'approved', 'disqualified', 'withdrawn'])
                ->default('registered')->index();
            $table->text('disqualify_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['tender_id', 'vendor_id']);
        });

        // Penawaran elektronik (terkunci hingga batas waktu)
        Schema::create('tender_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained('tenders')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->decimal('bid_amount', 20, 2)->default(0);
            $table->string('technical_doc_path')->nullable();
            $table->string('commercial_doc_path')->nullable();
            $table->string('document_path')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_locked')->default(true);   // terkunci sampai bid_close_at
            $table->boolean('is_sealed')->default(true);   // amplop digital tersegel
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('opened_at')->nullable();    // hasil pembukaan serentak
            $table->enum('status', ['draft', 'submitted', 'opened', 'invalid', 'withdrawn'])
                ->default('draft')->index();
            $table->boolean('admin_pass')->nullable();
            $table->boolean('tech_pass')->nullable();
            $table->text('evaluation_notes')->nullable();
            $table->decimal('final_score', 8, 2)->nullable();
            $table->unsignedSmallInteger('rank')->nullable();
            $table->timestamps();
            $table->unique(['tender_id', 'vendor_id']);
        });

        // Aanwijzing, pembukaan, klarifikasi, berita acara
        Schema::create('tender_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained('tenders')->cascadeOnDelete();
            $table->enum('event_type', ['publication', 'registration', 'aanwijzing', 'clarification', 'opening', 'award', 'other']);
            $table->timestamp('held_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('minutes_path')->nullable();    // berita acara / undangan
            $table->foreignId('conducted_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tender_events');
        Schema::dropIfExists('tender_submissions');
        Schema::dropIfExists('tender_participants');
        Schema::dropIfExists('tender_documents');
        Schema::dropIfExists('tender_items');
        Schema::dropIfExists('tenders');
    }
};
