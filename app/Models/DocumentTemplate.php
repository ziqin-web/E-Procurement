<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentTemplate extends Model
{
    protected $table = 'document_templates';

    protected $fillable = ['code', 'name', 'type', 'body', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
