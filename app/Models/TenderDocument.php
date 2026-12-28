<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenderDocument extends Model
{
    protected $table = 'tender_documents';

    protected $fillable = ['tender_id', 'title', 'doc_type', 'file_path', 'is_published'];

    protected $casts = ['is_published' => 'boolean'];

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class, 'tender_id');
    }
}
