<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contract extends Model
{
    protected $table = 'contracts';

    protected $fillable = [
        'number', 'title', 'description', 'vendor_id', 'division_id', 'pr_id', 'rfq_id',
        'tender_id', 'contract_type', 'value', 'used_value', 'start_date', 'end_date',
        'payment_terms', 'retention_rate', 'status', 'progress', 'document_path',
        'pic_user_id', 'obligations', 'created_by', 'activated_at', 'termination_reason',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'used_value' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'progress' => 'decimal:2',
        'activated_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ContractDocument::class, 'contract_id');
    }

    public function addenda(): HasMany
    {
        return $this->hasMany(ContractAddendum::class, 'contract_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ContractMilestone::class, 'contract_id');
    }

    public function progressLogs(): HasMany
    {
        return $this->hasMany(ContractProgressLog::class, 'contract_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'contract_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'contract_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getDaysLeftAttribute(): ?int
    {
        return $this->end_date?->diffInDays(now(), false);
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->end_date !== null
            && $this->end_date->between(now(), now()->addDays(30));
    }
}
