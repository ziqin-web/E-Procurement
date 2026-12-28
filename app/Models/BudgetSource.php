<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetSource extends Model
{
    protected $table = 'budget_sources';

    protected $fillable = [
        'code', 'name', 'year', 'total_amount', 'used_amount', 'division_id', 'status',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'used_amount' => 'decimal:2',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function remaining(): float
    {
        return (float) $this->total_amount - (float) $this->used_amount;
    }
}
