<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quotation extends Model
{
    protected $table = 'quotations';

    protected $fillable = [
        'rfq_id', 'vendor_id', 'total_amount', 'discount', 'notes', 'document_path', 'valid_until',
        'is_locked', 'submitted_at', 'opened_at', 'revised_at', 'status', 'score', 'rank',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'is_locked' => 'boolean',
        'submitted_at' => 'datetime',
        'opened_at' => 'datetime',
        'revised_at' => 'datetime',
        'score' => 'decimal:2',
    ];

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class, 'rfq_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class, 'quotation_id');
    }

    /** Buka penawaran setelah batas waktu (dipanggil sistem saat close_at lewat). */
    public function openIfDue(): bool
    {
        $rfq = $this->rfq;

        if ($rfq && $rfq->close_at && $rfq->close_at->isPast() && $this->is_locked) {
            $this->update(['is_locked' => false, 'opened_at' => now(), 'status' => 'submitted']);

            return true;
        }

        return false;
    }
}
