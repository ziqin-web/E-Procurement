<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanItem extends Model
{
    protected $table = 'plan_items';

    protected $fillable = [
        'plan_id', 'item_id', 'name', 'specification', 'quantity', 'unit',
        'estimated_price', 'estimated_total', 'schedule_date', 'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'estimated_price' => 'decimal:2',
        'schedule_date' => 'date',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ProcurementPlan::class, 'plan_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->estimated_total = round((float) $model->quantity * (float) $model->estimated_price, 2);
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
