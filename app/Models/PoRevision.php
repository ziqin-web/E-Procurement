<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoRevision extends Model
{
    protected $table = 'po_revisions';

    protected $fillable = ['po_id', 'revision_no', 'reason', 'changes', 'revised_by'];

    protected $casts = ['changes' => 'array'];

    public function po(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function reviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revised_by');
    }
}
