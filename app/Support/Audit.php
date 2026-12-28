<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class Audit
{
    public static function log(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        ?array $properties = null
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject?->getTable(),
            'subject_id' => $subject?->getKey(),
            'subject_label' => self::labelFor($subject),
            'description' => $description,
            'properties' => $properties,
            'ip_address' => Request::ip(),
            'user_agent' => str()->limit((string) Request::userAgent(), 240, ''),
            'created_at' => now(),
        ]);
    }

    protected static function labelFor(?Model $subject): ?string
    {
        if (! $subject) {
            return null;
        }

        foreach (['number', 'code', 'title', 'name', 'company_name'] as $field) {
            if (isset($subject->{$field}) && $subject->{$field}) {
                return (string) $subject->{$field};
            }
        }

        return $subject->getKey() ? $subject->getTable().' #'.$subject->getKey() : null;
    }
}
