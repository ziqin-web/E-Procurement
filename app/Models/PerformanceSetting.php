<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerformanceSetting extends Model
{
    protected $table = 'performance_settings';

    protected $fillable = ['aspect', 'label', 'weight', 'is_active', 'order'];

    protected $casts = ['weight' => 'decimal:2', 'is_active' => 'boolean'];
}
