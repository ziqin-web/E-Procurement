<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 04. Approval Management — konfigurasi workflow berjenjang
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('module', 50)->index();  // PR, PO, CONTRACT, INVOICE, TENDER...
            $table->foreignId('division_id')->nullable()->index();
            $table->decimal('min_amount', 20, 2)->default(0);
            $table->decimal('max_amount', 20, 2)->nullable(); // null = tanpa batas atas
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('priority')->default(0);
            $table->timestamps();
        });

        Schema::create('approval_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained('approval_workflows')->cascadeOnDelete();
            $table->unsignedSmallInteger('level');
            $table->string('name');
            $table->string('role')->nullable();       // role yang berwenang
            $table->foreignId('user_id')->nullable(); // atau user spesifik
            $table->foreignId('division_id')->nullable();
            $table->boolean('can_delegate')->default(true);
            $table->timestamps();
            $table->unique(['workflow_id', 'level']);
        });

        // Instance persetujuan pada dokumen tertentu
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type')->index();
            $table->bigInteger('subject_id')->index();
            $table->string('subject_label')->nullable();
            $table->foreignId('workflow_id')->nullable();
            $table->unsignedSmallInteger('current_level')->default(1);
            $table->unsignedSmallInteger('total_level')->default(1);
            $table->decimal('amount', 20, 2)->default(0);
            $table->enum('status', ['pending', 'approved', 'rejected', 'revision'])->default('pending')->index();
            $table->foreignId('requested_by')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['subject_type', 'subject_id']);
        });

        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_id')->constrained('approvals')->cascadeOnDelete();
            $table->unsignedSmallInteger('level');
            $table->enum('action', ['approve', 'reject', 'revise', 'submit', 'delegate']);
            $table->text('comment')->nullable();
            $table->foreignId('actor_id');
            $table->foreignId('delegated_to')->nullable();
            $table->timestamp('acted_at')->useCurrent();
            $table->timestamps();
            $table->index(['approval_id', 'level']);
        });

        // Delegasi persetujuan
        Schema::create('delegations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('module', 50)->nullable(); // null = semua modul
            $table->timestamp('start_at');
            $table->timestamp('end_at');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delegations');
        Schema::dropIfExists('approval_actions');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('approval_levels');
        Schema::dropIfExists('approval_workflows');
    }
};
