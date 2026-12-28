<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 09. Bid Evaluation
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();         // EV-2026-0001
            $table->string('subject_type', 20)->index();    // TENDER, RFQ
            $table->bigInteger('subject_id')->index();
            $table->string('title');
            $table->enum('status', ['draft', 'ongoing', 'completed', 'approved', 'rejected'])
                ->default('draft')->index();
            $table->decimal('admin_weight', 5, 2)->default(20);   // bobot %
            $table->decimal('technical_weight', 5, 2)->default(40);
            $table->decimal('price_weight', 5, 2)->default(40);
            $table->foreignId('recommended_vendor_id')->nullable();
            $table->text('recommendation_notes')->nullable();
            $table->string('document_path')->nullable();    // berita acara evaluasi
            $table->foreignId('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['subject_type', 'subject_id']);
        });

        // Panitia / tim evaluasi
        Schema::create('evaluation_committees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignId('user_id');
            $table->string('role', 30)->default('member'); // chair, member, secretary
            $table->timestamps();
            $table->unique(['evaluation_id', 'user_id']);
        });

        // Kriteria & bobot penilaian
        Schema::create('evaluation_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->string('name');
            $table->enum('group', ['admin', 'technical', 'price'])->default('technical');
            $table->decimal('weight', 6, 2)->default(0);    // bobot dalam grup (%)
            $table->decimal('max_score', 6, 2)->default(100);
            $table->unsignedSmallInteger('order')->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Skor peserta per kriteria
        Schema::create('evaluation_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('evaluation_criteria')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 8, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('scored_by')->nullable();
            $table->timestamps();
            $table->unique(['evaluation_id', 'criterion_id', 'vendor_id']);
        });

        // Peringkat & rekomendasi pemenang
        Schema::create('evaluation_rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->decimal('admin_score', 8, 2)->default(0);
            $table->decimal('technical_score', 8, 2)->default(0);
            $table->decimal('price_score', 8, 2)->default(0);
            $table->decimal('total_score', 8, 2)->default(0);
            $table->unsignedSmallInteger('rank')->nullable();
            $table->boolean('is_winner')->default(false);
            $table->enum('result', ['pending', 'winner', 'runner_up', 'lost', 'disqualified'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['evaluation_id', 'vendor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_rankings');
        Schema::dropIfExists('evaluation_scores');
        Schema::dropIfExists('evaluation_criteria');
        Schema::dropIfExists('evaluation_committees');
        Schema::dropIfExists('evaluations');
    }
};
