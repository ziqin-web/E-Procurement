<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptAttachment extends Model
{
    protected $table = 'receipt_attachments';

    protected $fillable = ['receipt_id', 'title', 'file_path', 'uploaded_by'];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'receipt_id');
    }
}
