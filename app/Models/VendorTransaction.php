<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorTransaction extends Model
{
    protected $table = 'vendor_transactions';

    protected $fillable = ['vendor_id', 'doc_type', 'doc_id', 'doc_number', 'amount', 'transacted_at'];

    protected $casts = ['amount' => 'decimal:2', 'transacted_at' => 'date'];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
