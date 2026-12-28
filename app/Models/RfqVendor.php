<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RfqVendor extends Model
{
    protected $table = 'rfq_vendors';

    protected $fillable = [
        'rfq_id', 'vendor_id', 'invited_at', 'status', 'access_token', 'decline_reason',
    ];

    protected $casts = ['invited_at' => 'datetime'];

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class, 'rfq_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function quotation()
    {
        return $this->hasOne(Quotation::class, 'vendor_id', 'vendor_id')
            ->where('rfq_id', $this->rfq_id);
    }
}
