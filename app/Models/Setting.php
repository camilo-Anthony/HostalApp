<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group', 'type', 'description'];

    /**
     * Get a setting value by key with optional default.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();
        if (!$setting) return $default;

        return match ($setting->type) {
            'integer' => (int) $setting->value,
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($setting->value, true),
            default => $setting->value,
        };
    }

    /**
     * Set a setting value by key.
     */
    public static function setValue(string $key, mixed $value): void
    {
        $setting = static::where('key', $key)->first();
        if ($setting) {
            $setting->update(['value' => is_array($value) ? json_encode($value) : (string) $value]);
        }
    }

    /**
     * Tipos de habitación por defecto (fallback si no hay configuración en BD).
     */
    public const DEFAULT_ROOM_TYPES = [
        'single' => 'Simple',
        'double' => 'Doble',
        'matrimonial' => 'Matrimonial',
        'suite' => 'Suite',
        'dormitory' => 'Dormitorio',
    ];

    /**
     * Obtener tipos de habitación configurados por el hotel.
     * Retorna array asociativo ['slug' => 'Label'].
     */
    public static function getRoomTypes(): array
    {
        $types = self::getValue('room.types');
        if (is_array($types) && !empty($types)) {
            return $types;
        }
        return self::DEFAULT_ROOM_TYPES;
    }
}
