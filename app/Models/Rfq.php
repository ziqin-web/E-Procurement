<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rfq extends Model
{
    protected $table = 'rfqs';

    protected $fillable = [
        'number', 'title', 'description', 'division_id', 'category_id', 'plan_id', 'pr_id',
        'budget_amount', 'location', 'publish_at', 'close_at', 'clarification_open_at',
        'selection_method', 'status', 'awarded_vendor_id', 'awarded_amount', 'award_notes', 'created_by',
    ];

    protected $casts = [
        'budget_amount' => 'decimal:2',
        'publish_at' => 'datetime',
        'close_at' => 'datetime',
        'clarification_open_at' => 'datetime',
        'awarded_amount' => 'decimal:2',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function pr(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'pr_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ProcurementPlan::class, 'plan_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RfqItem::class, 'rfq_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(RfqVendor::class, 'rfq_id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class, 'rfq_id');
    }

    public function clarifications(): HasMany
    {
        return $this->hasMany(Clarification::class, 'subject_id')->where('subject_type', 'RFQ');
    }

    public function awardedVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'awarded_vendor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isClosed(): bool
    {
        return $this->close_at !== null && $this->close_at->isPast();
    }
}
