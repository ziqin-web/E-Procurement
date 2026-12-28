<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenderParticipant extends Model
{
    protected $table = 'tender_participants';

    protected $fillable = [
        'tender_id', 'vendor_id', 'registered_at', 'status', 'disqualify_reason',
        'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'registered_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class, 'tender_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
