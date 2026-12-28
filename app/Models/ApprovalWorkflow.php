<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalWorkflow extends Model
{
    protected $table = 'approval_workflows';

    protected $fillable = [
        'name', 'module', 'division_id', 'min_amount', 'max_amount', 'is_active', 'priority',
    ];

    protected $casts = [
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function levels(): HasMany
    {
        return $this->hasMany(ApprovalLevel::class, 'workflow_id')->orderBy('level');
    }

    /** Cari workflow yang cocok untuk modul + nominal + divisi. */
    public static function matchFor(string $module, float $amount, ?int $divisionId = null): ?self
    {
        return static::where('module', $module)
            ->where('is_active', true)
            ->where('min_amount', '<=', $amount)
            ->where(function ($q) use ($amount) {
                $q->whereNull('max_amount')->orWhere('max_amount', '>=', $amount);
            })
            ->where(function ($q) use ($divisionId) {
                $q->whereNull('division_id');
                if ($divisionId) {
                    $q->orWhere('division_id', $divisionId);
                }
            })
            ->orderByDesc('priority')
            ->orderByDesc('min_amount')
            ->with('levels')
            ->first();
    }
}
