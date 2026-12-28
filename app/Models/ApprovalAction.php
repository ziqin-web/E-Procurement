<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalAction extends Model
{
    protected $table = 'approval_actions';

    protected $fillable = [
        'approval_id', 'level', 'action', 'comment', 'actor_id', 'delegated_to', 'acted_at',
    ];

    protected $casts = ['acted_at' => 'datetime'];

    public function approval(): BelongsTo
    {
        return $this->belongsTo(Approval::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
