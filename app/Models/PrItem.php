<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrItem extends Model
{
    protected $table = 'pr_items';

    protected $fillable = [
        'pr_id', 'item_id', 'name', 'specification', 'quantity', 'unit', 'estimated_price',
        'estimated_total', 'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'estimated_price' => 'decimal:2',
    ];

    public function pr(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'pr_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->estimated_total = round((float) $model->quantity * (float) $model->estimated_price, 2);
        });
    }
}
