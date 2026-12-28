<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcurementPlan extends Model
{
    protected $table = 'procurement_plans';

    protected $fillable = [
        'code', 'year', 'division_id', 'category_id', 'budget_source_id', 'title', 'description',
        'estimated_amount', 'realized_amount', 'schedule_date', 'schedule_end', 'procurement_method',
        'status', 'notes', 'created_by',
    ];

    protected $casts = [
        'estimated_amount' => 'decimal:2',
        'realized_amount' => 'decimal:2',
        'schedule_date' => 'date',
        'schedule_end' => 'date',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function budgetSource(): BelongsTo
    {
        return $this->belongsTo(BudgetSource::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlanItem::class, 'plan_id');
    }

    public function budgetLogs(): HasMany
    {
        return $this->hasMany(PlanBudgetLog::class, 'plan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getRemainingAttribute(): float
    {
        return (float) $this->estimated_amount - (float) $this->realized_amount;
    }
}
