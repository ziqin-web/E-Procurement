<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 01. Struktur organisasi & divisi
        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->foreignId('parent_id')->nullable();
            $table->foreignId('head_id')->nullable();
            $table->string('budget_code', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Pengaturan sistem (key/value)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string'); // string, number, boolean, json
            $table->string('group')->default('general');
            $table->string('label')->nullable();
            $table->timestamps();
        });

        // Master kategori barang & jasa
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->enum('type', ['goods', 'service'])->default('goods');
            $table->foreignId('parent_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Master barang & jasa
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 50)->unique();
            $table->string('name');
            $table->text('specification')->nullable();
            $table->string('unit', 30);
            $table->foreignId('category_id')->nullable()->index();
            $table->decimal('estimated_price', 18, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Sumber anggaran
        Schema::create('budget_sources', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('year');
            $table->decimal('total_amount', 20, 2)->default(0);
            $table->decimal('used_amount', 20, 2)->default(0);
            $table->foreignId('division_id')->nullable()->index();
            $table->enum('status', ['active', 'closed'])->default('active');
            $table->timestamps();
        });

        // Penomoran dokumen otomatis: PR-2026-0001
        Schema::create('document_counters', function (Blueprint $table) {
            $table->id();
            $table->string('doc_type', 30);      // PR, PO, RFQ, TND, INV, BAST, KTR
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['doc_type', 'year']);
        });

        // Audit trail / activity log
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('action', 50)->index(); // created, updated, approved, rejected, login, dsb
            $table->string('subject_type')->nullable();
            $table->bigInteger('subject_id')->nullable()->index();
            $table->string('subject_label')->nullable();
            $table->text('description')->nullable();
            $table->json('properties')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });

        // Notifikasi aplikasi
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Template dokumen (PO, BAST, berita acara, dsb)
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->enum('type', ['pdf', 'excel', 'word'])->default('pdf');
            $table->longText('body')->nullable(); // template blade/html
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_templates');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('document_counters');
        Schema::dropIfExists('budget_sources');
        Schema::dropIfExists('items');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('divisions');
    }
};
