<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractAddendum extends Model
{
    protected $table = 'contract_addenda';

    protected $fillable = [
        'contract_id', 'addendum_no', 'title', 'description', 'value_change', 'date_change',
        'new_value', 'new_end_date', 'document_path', 'status', 'approved_by',
    ];

    protected $casts = [
        'value_change' => 'decimal:2',
        'new_value' => 'decimal:2',
        'date_change' => 'date',
        'new_end_date' => 'date',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }
}
