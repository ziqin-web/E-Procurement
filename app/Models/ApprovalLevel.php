<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalLevel extends Model
{
    protected $table = 'approval_levels';

    protected $fillable = [
        'workflow_id', 'level', 'name', 'role', 'user_id', 'division_id', 'can_delegate',
    ];

    protected $casts = ['can_delegate' => 'boolean'];

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'workflow_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
