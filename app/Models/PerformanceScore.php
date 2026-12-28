<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceScore extends Model
{
    protected $table = 'performance_scores';

    protected $fillable = [
        'assessment_id', 'aspect', 'weight', 'score', 'weighted_score', 'notes',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'score' => 'decimal:2',
        'weighted_score' => 'decimal:2',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(PerformanceAssessment::class, 'assessment_id');
    }
}
