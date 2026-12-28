<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanBudgetLog extends Model
{
    protected $table = 'plan_budget_logs';

    public $timestamps = false;

    protected $fillable = ['plan_id', 'ref_type', 'ref_id', 'amount', 'direction', 'notes', 'created_at'];

    protected $casts = ['amount' => 'decimal:2', 'created_at' => 'datetime'];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ProcurementPlan::class, 'plan_id');
    }
}
