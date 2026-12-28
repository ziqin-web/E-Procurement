<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Approval extends Model
{
    protected $table = 'approvals';

    protected $fillable = [
        'subject_type', 'subject_id', 'subject_label', 'workflow_id', 'current_level',
        'total_level', 'amount', 'status', 'requested_by', 'requested_at', 'completed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'requested_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class);
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ApprovalAction::class)->orderBy('level')->orderBy('id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** Pengguna yang berwenang menyetujui level saat ini (termasuk delegasi). */
    public function currentApprovers()
    {
        $level = $this->workflow?->levels()->where('level', $this->current_level)->first();

        if (! $level) {
            return collect();
        }

        $users = User::query()->where('is_active', true);

        if ($level->user_id) {
            $users->where('id', $level->user_id);
        } elseif ($level->role) {
            $users->role($level->role);
        } elseif ($level->division_id) {
            $users->where('division_id', $level->division_id);
        }

        $direct = $users->get();

        // tambahkan delegasi aktif
        $delegated = User::whereIn('id', Delegation::query()
            ->whereIn('from_user_id', $direct->pluck('id'))
            ->where('is_active', true)
            ->where('start_at', '<=', now())
            ->where('end_at', '>=', now())
            ->pluck('to_user_id'))->get();

        return $direct->merge($delegated)->unique('id');
    }
}
