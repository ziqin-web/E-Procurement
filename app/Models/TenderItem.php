<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenderItem extends Model
{
    protected $table = 'tender_items';

    protected $fillable = [
        'tender_id', 'item_id', 'name', 'specification', 'quantity', 'unit', 'target_price', 'notes',
    ];

    protected $casts = ['quantity' => 'decimal:2', 'target_price' => 'decimal:2'];

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class, 'tender_id');
    }
}
