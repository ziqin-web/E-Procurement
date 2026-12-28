<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseRequisition extends Model
{
    protected $table = 'purchase_requisitions';

    protected $fillable = [
        'number', 'division_id', 'requester_id', 'plan_id', 'title', 'description', 'priority',
        'needed_at', 'estimated_total', 'status', 'approval_id', 'budget_source_id',
        'converted_type', 'converted_id', 'notes', 'cancelled_by', 'submitted_at', 'approved_at',
    ];

    protected $casts = [
        'estimated_total' => 'decimal:2',
        'needed_at' => 'date',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ProcurementPlan::class, 'plan_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrItem::class, 'pr_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PrDocument::class, 'pr_id');
    }

    public function approval(): BelongsTo
    {
        return $this->belongsTo(Approval::class);
    }

    public function budgetSource(): BelongsTo
    {
        return $this->belongsTo(BudgetSource::class);
    }
}
