<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractProgressLog extends Model
{
    protected $table = 'contract_progress_logs';

    protected $fillable = [
        'contract_id', 'progress', 'notes', 'attachment_path', 'reported_by', 'reported_at',
    ];

    protected $casts = ['progress' => 'decimal:2', 'reported_at' => 'date'];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }
}
