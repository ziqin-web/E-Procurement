<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasRoles;
    use Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'division_id', 'vendor_id', 'phone',
        'avatar', 'position', 'is_active', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function isVendor(): bool
    {
        return $this->hasRole('vendor');
    }

    /** Semua approval yang menunggu user ini (termasuk delegasi). */
    public function pendingApprovals()
    {
        $roleNames = $this->getRoleNames();
        $delegatedFrom = Delegation::query()
            ->where('to_user_id', $this->id)
            ->where('is_active', true)
            ->where('start_at', '<=', now())
            ->where('end_at', '>=', now())
            ->pluck('from_user_id');

        $ids = Approval::query()
            ->where('status', 'pending')
            ->with(['workflow.levels', 'actions'])
            ->get()
            ->filter(fn (Approval $approval) => $approval->currentApprovers()->contains('id', $this->id))
            ->pluck('id');

        return Approval::query()->whereIn('id', $ids)->latest();
    }
}
