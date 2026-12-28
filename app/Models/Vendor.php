<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $table = 'vendors';

    protected $fillable = [
        'code', 'company_name', 'npwp', 'business_license_no', 'business_type', 'business_field',
        'classification', 'address', 'city', 'province', 'postal_code', 'phone', 'fax', 'email',
        'website', 'pic_name', 'pic_phone', 'pic_email', 'bank_name', 'bank_account_no',
        'bank_account_name', 'score', 'is_approved', 'is_blacklisted', 'blacklist_reason',
        'blacklisted_at', 'status', 'rejection_reason', 'verified_by', 'verified_at', 'created_by',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'is_approved' => 'boolean',
        'is_blacklisted' => 'boolean',
        'verified_at' => 'datetime',
        'blacklisted_at' => 'datetime',
    ];

    protected $appends = ['is_avl'];

    public function getIsAvlAttribute(): bool
    {
        return $this->is_approved && ! $this->is_blacklisted && $this->status === 'approved';
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VendorDocument::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(VendorCertificate::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'vendor_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(VendorTransaction::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function performanceAssessments(): HasMany
    {
        return $this->hasMany(PerformanceAssessment::class);
    }

    public function expiringDocuments(int $days = 30)
    {
        return $this->documents()
            ->whereNotNull('valid_until')
            ->whereBetween('valid_until', [now()->toDateString(), now()->addDays($days)->toDateString()]);
    }
}
