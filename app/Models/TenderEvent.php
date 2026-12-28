<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenderEvent extends Model
{
    protected $table = 'tender_events';

    protected $fillable = [
        'tender_id', 'event_type', 'held_at', 'notes', 'minutes_path', 'conducted_by',
    ];

    protected $casts = ['held_at' => 'datetime'];

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class, 'tender_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conducted_by');
    }
}
