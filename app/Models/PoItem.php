<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoItem extends Model
{
    protected $table = 'po_items';

    protected $fillable = [
        'po_id', 'item_id', 'name', 'specification', 'quantity', 'unit', 'unit_price',
        'discount', 'tax_rate', 'total_price', 'received_qty', 'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'received_qty' => 'decimal:2',
    ];

    public function po(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->total_price = round(
                (float) $model->quantity * (float) $model->unit_price - (float) $model->discount,
                2
            );
        });
    }
}
