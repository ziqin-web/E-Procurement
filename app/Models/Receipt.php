<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receipt extends Model
{
    protected $table = 'receipts';

    protected $fillable = [
        'number', 'po_id', 'contract_id', 'title', 'receipt_type', 'receipt_mode', 'received_at',
        'received_by', 'verified_by', 'verified_at', 'status', 'notes', 'discrepancy_notes',
        'rejection_reason', 'bast_path', 'created_by',
    ];

    protected $casts = [
        'received_at' => 'date',
        'verified_at' => 'datetime',
    ];

    public function po(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReceiptItem::class, 'receipt_id');
    }

    public function discrepancies(): HasMany
    {
        return $this->hasMany(ReceiptDiscrepancy::class, 'receipt_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReceiptAttachment::class, 'receipt_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
