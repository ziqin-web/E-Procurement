<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenderSubmission extends Model
{
    protected $table = 'tender_submissions';

    protected $fillable = [
        'tender_id', 'vendor_id', 'bid_amount', 'technical_doc_path', 'commercial_doc_path',
        'document_path', 'notes', 'is_locked', 'is_sealed', 'submitted_at', 'locked_at', 'opened_at',
        'status', 'admin_pass', 'tech_pass', 'evaluation_notes', 'final_score', 'rank',
    ];

    protected $casts = [
        'bid_amount' => 'decimal:2',
        'is_locked' => 'boolean',
        'is_sealed' => 'boolean',
        'submitted_at' => 'datetime',
        'locked_at' => 'datetime',
        'opened_at' => 'datetime',
        'admin_pass' => 'boolean',
        'tech_pass' => 'boolean',
        'final_score' => 'decimal:2',
    ];

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class, 'tender_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** Penawaran hanya terbuka (nilai terlihat) setelah bid_open_at. */
    public function getCanViewBidAttribute(): bool
    {
        $tender = $this->tender;

        return ! $this->is_locked
            && ($tender === null || $tender->bid_open_at === null || $tender->bid_open_at->isPast());
    }
}
