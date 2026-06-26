<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group', 'type', 'description'];

    protected static $cache = [];

    /**
     * Get a setting value by key with optional default.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key] ?? $default;
        }

        $setting = static::where('key', $key)->first();
        if (!$setting) {
            self::$cache[$key] = null;
            return $default;
        }

        $parsed = match ($setting->type) {
            'integer' => (int) $setting->value,
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($setting->value, true),
            default => $setting->value,
        };

        self::$cache[$key] = $parsed;
        return $parsed;
    }

    /**
     * Set a setting value by key.
     */
    public static function setValue(string $key, mixed $value, string $group = 'operations'): void
    {
        $valToSave = is_array($value) ? json_encode($value) : (string) $value;
        
        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $valToSave,
                'type' => is_array($value) ? 'json' : 'string',
                'group' => $group, // Grupo por defecto
            ]
        );
    }

    /**
     * Tipos de habitación por defecto (fallback si no hay configuración en BD).
     */
    public const DEFAULT_ROOM_TYPES = [];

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
