<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = ['key', 'value', 'type', 'group', 'label'];

    public function getValueAttribute($value)
    {
        return match ($this->type) {
            'number' => is_numeric($value) ? $value + 0 : $value,
            'boolean' => in_array($value, ['1', 'true', true], true),
            'json' => json_decode($value, true),
            default => $value,
        };
    }

    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function set(string $key, $value, string $type = 'string', string $group = 'general'): static
    {
        return static::updateOrCreate(['key' => $key], [
            'value' => is_array($value) ? json_encode($value) : (string) $value,
            'type' => $type,
            'group' => $group,
        ]);
    }
}
