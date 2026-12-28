<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 05. Vendor Management
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('company_name');
            $table->string('npwp', 30)->nullable();
            $table->string('business_license_no', 50)->nullable(); // NIB
            $table->enum('business_type', ['individual', 'pt', 'cv', 'commanditaire', 'cooperative', 'other'])->default('pt');
            $table->string('business_field')->nullable();
            $table->string('classification')->nullable();         // golongan/kategori vendor
            $table->string('address')->nullable();
            $table->string('city', 60)->nullable();
            $table->string('province', 60)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('fax', 30)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('website')->nullable();
            $table->string('pic_name')->nullable();
            $table->string('pic_phone', 30)->nullable();
            $table->string('pic_email', 100)->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_no', 40)->nullable();
            $table->string('bank_account_name')->nullable();
            $table->decimal('score', 5, 2)->default(0);           // skor performa terakhir
            $table->boolean('is_approved')->default(false);       // masuk Approved Vendor List
            $table->boolean('is_blacklisted')->default(false);
            $table->text('blacklist_reason')->nullable();
            $table->timestamp('blacklisted_at')->nullable();
            $table->enum('status', ['registered', 'pending_verification', 'approved', 'rejected', 'inactive'])
                ->default('registered')->index();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Dokumen legalitas vendor + masa berlaku
        Schema::create('vendor_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('doc_type', 50)->index(); // NIB, NPWP, SIUP, NIK, Akta, Surat Keterangan, Sertifikat
            $table->string('doc_number')->nullable();
            $table->string('file_path')->nullable();
            $table->date('issued_at')->nullable();
            $table->date('valid_until')->nullable()->index();
            $table->enum('status', ['pending', 'verified', 'rejected', 'expired'])->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        // Dokumen penawaran vendor (sertifikat, katalog, dsb)
        Schema::create('vendor_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('issuer')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        // Riwayat transaksi vendor (diisi otomatis dari PO)
        Schema::create('vendor_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('doc_type', 20);   // PO, CONTRACT
            $table->bigInteger('doc_id');
            $table->string('doc_number');
            $table->decimal('amount', 20, 2)->default(0);
            $table->date('transacted_at')->nullable();
            $table->timestamps();
            $table->index(['doc_type', 'doc_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_transactions');
        Schema::dropIfExists('vendor_certificates');
        Schema::dropIfExists('vendor_documents');
        Schema::dropIfExists('vendors');
    }
};
