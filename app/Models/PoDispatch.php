<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoDispatch extends Model
{
    protected $table = 'po_dispatches';

    protected $fillable = ['po_id', 'channel', 'sent_to', 'notes', 'sent_by', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public function po(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
