<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tender extends Model
{
    protected $table = 'tenders';

    protected $fillable = [
        'number', 'title', 'description', 'division_id', 'category_id', 'plan_id', 'pr_id',
        'tender_type', 'estimated_budget', 'location', 'publish_at', 'registration_close_at',
        'aanwijzing_at', 'bid_close_at', 'bid_open_at', 'status', 'awarded_vendor_id',
        'awarded_amount', 'award_notes', 'created_by',
    ];

    protected $casts = [
        'estimated_budget' => 'decimal:2',
        'publish_at' => 'datetime',
        'registration_close_at' => 'datetime',
        'aanwijzing_at' => 'datetime',
        'bid_close_at' => 'datetime',
        'bid_open_at' => 'datetime',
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
        return $this->hasMany(TenderItem::class, 'tender_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TenderDocument::class, 'tender_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(TenderParticipant::class, 'tender_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TenderSubmission::class, 'tender_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TenderEvent::class, 'tender_id');
    }

    public function awardedVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'awarded_vendor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function biddingClosed(): bool
    {
        return $this->bid_close_at !== null && $this->bid_close_at->isPast();
    }
}
