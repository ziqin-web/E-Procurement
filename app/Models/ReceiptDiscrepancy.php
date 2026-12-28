<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptDiscrepancy extends Model
{
    protected $table = 'receipt_discrepancies';

    protected $fillable = [
        'receipt_id', 'type', 'description', 'quantity', 'action', 'resolution', 'status', 'resolved_at',
    ];

    protected $casts = ['quantity' => 'decimal:2', 'resolved_at' => 'datetime'];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'receipt_id');
    }
}
