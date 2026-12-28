<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    protected $table = 'quotation_items';

    protected $fillable = [
        'quotation_id', 'rfq_item_id', 'name', 'quantity', 'unit', 'unit_price', 'total_price', 'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->total_price = round((float) $model->quantity * (float) $model->unit_price, 2);
        });
    }
}
