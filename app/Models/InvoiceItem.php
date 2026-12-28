<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $table = 'invoice_items';

    protected $fillable = ['invoice_id', 'name', 'quantity', 'unit', 'unit_price', 'total_price', 'notes'];

    protected $casts = ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->total_price = round((float) $model->quantity * (float) $model->unit_price, 2);
        });
    }
}
