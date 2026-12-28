<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorCertificate extends Model
{
    protected $table = 'vendor_certificates';

    protected $fillable = ['vendor_id', 'name', 'issuer', 'valid_until', 'file_path'];

    protected $casts = ['valid_until' => 'date'];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
