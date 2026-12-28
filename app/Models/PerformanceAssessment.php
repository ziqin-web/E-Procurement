<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PerformanceAssessment extends Model
{
    protected $table = 'performance_assessments';

    protected $fillable = [
        'number', 'vendor_id', 'period', 'assessor_id', 'total_score', 'grade',
        'recommendation', 'notes', 'status', 'approved_by', 'assessed_at',
    ];

    protected $casts = [
        'total_score' => 'decimal:2',
        'assessed_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(PerformanceScore::class, 'assessment_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }

    /** Hitung ulang total skor dari aspek, perbarui skor vendor & grade. */
    public function recalculate(): void
    {
        $this->scores->each(function ($score) {
            $score->update(['weighted_score' => round($score->score * $score->weight / 100, 2)]);
        });

        $total = round($this->scores()->sum('weighted_score'), 2);
        $grade = match (true) {
            $total >= 90 => 'A',
            $total >= 80 => 'B',
            $total >= 70 => 'C',
            default => 'D',
        };

        $recommendation = match ($grade) {
            'A', 'B' => 'continue',
            'C' => 'improve',
            default => 'warning',
        };

        $this->update([
            'total_score' => $total,
            'grade' => $grade,
            'recommendation' => $recommendation,
        ]);

        $this->vendor()->update(['score' => $total]);
    }
}
