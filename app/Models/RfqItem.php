<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RfqItem extends Model
{
    protected $table = 'rfq_items';

    protected $fillable = [
        'rfq_id', 'item_id', 'name', 'specification', 'quantity', 'unit', 'target_price', 'notes',
    ];

    protected $casts = ['quantity' => 'decimal:2', 'target_price' => 'decimal:2'];

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class, 'rfq_id');
    }
}
