<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 14. Vendor Performance Management
        Schema::create('performance_assessments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();          // VPA-2026-0001
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('period', 20);                    // 2026, 2026-Q1, 2026-01
            $table->foreignId('assessor_id')->nullable();
            $table->decimal('total_score', 6, 2)->default(0);
            $table->string('grade', 10)->nullable();         // A, B, C, D
            $table->enum('recommendation', ['continue', 'improve', 'warning', 'terminate'])->default('continue');
            $table->text('notes')->nullable();
            $table->enum('status', ['draft', 'submitted', 'approved'])->default('draft')->index();
            $table->foreignId('approved_by')->nullable();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();
            $table->unique(['vendor_id', 'period']);
        });

        // Penilaian per aspek (kualitas, waktu, harga, kepatuhan, pelayanan)
        Schema::create('performance_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('performance_assessments')->cascadeOnDelete();
            $table->string('aspect', 50);                    // quality, timeliness, price, compliance, service
            $table->decimal('weight', 6, 2)->default(20);    // bobot %
            $table->decimal('score', 6, 2)->default(0);      // skor 0-100
            $table->decimal('weighted_score', 8, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['assessment_id', 'aspect']);
        });

        // Konfigurasi bobot aspek penilaian (bisa diubah admin)
        Schema::create('performance_settings', function (Blueprint $table) {
            $table->id();
            $table->string('aspect', 50)->unique();
            $table->string('label');
            $table->decimal('weight', 6, 2)->default(20);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_settings');
        Schema::dropIfExists('performance_scores');
        Schema::dropIfExists('performance_assessments');
    }
};
