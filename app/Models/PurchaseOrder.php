<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    protected $table = 'purchase_orders';

    protected $fillable = [
        'number', 'vendor_id', 'division_id', 'pr_id', 'rfq_id', 'tender_id', 'contract_id',
        'plan_id', 'subject', 'description', 'issue_date', 'delivery_date', 'delivery_place',
        'payment_terms', 'subtotal', 'discount', 'tax_rate', 'tax_amount', 'grand_total',
        'status', 'approval_id', 'parent_po_id', 'created_by', 'cancelled_by', 'cancel_reason',
        'notes', 'sent_at', 'approved_at',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'delivery_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'sent_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function pr(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'pr_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class, 'rfq_id');
    }

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class, 'tender_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ProcurementPlan::class, 'plan_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PoItem::class, 'po_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PoRevision::class, 'po_id');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(PoDispatch::class, 'po_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class, 'po_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'po_id');
    }

    public function approval(): BelongsTo
    {
        return $this->belongsTo(Approval::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recalculateTotals(): void
    {
        $subtotal = (float) $this->items()->sum('total_price');
        $tax = ($subtotal - (float) $this->discount) * ((float) $this->tax_rate / 100);

        $this->update([
            'subtotal' => $subtotal,
            'tax_amount' => round($tax, 2),
            'grand_total' => round($subtotal - (float) $this->discount + $tax, 2),
        ]);
    }
}
