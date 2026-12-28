<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationRanking extends Model
{
    protected $table = 'evaluation_rankings';

    protected $fillable = [
        'evaluation_id', 'vendor_id', 'admin_score', 'technical_score', 'price_score',
        'total_score', 'rank', 'is_winner', 'result', 'notes',
    ];

    protected $casts = [
        'admin_score' => 'decimal:2',
        'technical_score' => 'decimal:2',
        'price_score' => 'decimal:2',
        'total_score' => 'decimal:2',
        'is_winner' => 'boolean',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'evaluation_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
