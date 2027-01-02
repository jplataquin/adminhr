<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SystemRegistry extends Model
{
    use HasFactory;

    protected $table = 'system_registries';

    protected $fillable = [
        'key',
        'value',
        'type',
        'description',
    ];

    /**
     * Protected default keys that cannot be deleted.
     */
    public const DEFAULT_KEYS = [
        'LEAVES_PER_YEAR',
        'WORKING_DAYS_PER_YEAR',
        'NON_WORKING_DAYS',
        'DAILY_RATE_MONTH_FACTOR',
    ];

    /**
     * Check if a key is a protected default system key.
     */
    public static function isDefaultKey(string $key): bool
    {
        return in_array(self::formatKey($key), self::DEFAULT_KEYS, true);
    }

    /**
     * Check if this instance is a protected default system key.
     */
    public function isDefault(): bool
    {
        return self::isDefaultKey($this->key ?? '');
    }

    /**
     * Standardize key to ALL_CAPS_SNAKE_CASE.
     */
    public static function formatKey(string $key): string
    {
        $key = trim($key);

        // Replace spaces and hyphens with underscores
        $key = preg_replace('/[\s\-]+/', '_', $key);

        // Convert camelCase to snake_case if there are lowercase letters
        if (preg_match('/[a-z]/', $key)) {
            $key = Str::snake($key);
        }

        // Normalize multiple consecutive underscores
        $key = preg_replace('/_+/', '_', $key);

        return strtoupper($key);
    }

    /**
     * Set the key attribute in ALL_CAPS_SNAKE_CASE.
     */
    public function setKeyAttribute($value): void
    {
        $this->attributes['key'] = self::formatKey($value);
    }

    /**
     * Get the casted value based on type.
     */
    public function getCastedValueAttribute()
    {
        return self::castValue($this->value, $this->type);
    }

    /**
     * Helper to cast values based on their stored type.
     */
    public static function castValue($value, ?string $type)
    {
        if (is_null($value)) {
            return null;
        }

        return match ($type) {
            'integer', 'int' => (int) $value,
            'float', 'double', 'decimal' => (float) $value,
            'boolean', 'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json', 'array' => json_decode($value, true) ?? [],
            default => (string) $value,
        };
    }

    /**
     * Get a registry value by key, leveraging cache.
     */
    public static function get(string $key, $default = null)
    {
        $formattedKey = self::formatKey($key);
        $cacheKey = "system_registry:{$formattedKey}";

        return Cache::rememberForever($cacheKey, function () use ($formattedKey, $default) {
            $item = self::where('key', $formattedKey)->first();

            if (! $item) {
                return $default;
            }

            return $item->casted_value;
        });
    }

    /**
     * Set a registry value, automatically updating cache.
     */
    public static function set(string $key, $value, ?string $type = null, ?string $description = null): self
    {
        $formattedKey = self::formatKey($key);

        $item = self::firstOrNew(['key' => $formattedKey]);
        $item->value = (string) $value;

        if ($type) {
            $item->type = $type;
        }

        if ($description) {
            $item->description = $description;
        }

        $item->save();

        return $item;
    }

    protected static function booted(): void
    {
        static::deleting(function (SystemRegistry $registry) {
            if ($registry->isDefault()) {
                return false;
            }
        });

        static::saved(function (SystemRegistry $registry) {
            Cache::forget("system_registry:{$registry->key}");
        });

        static::deleted(function (SystemRegistry $registry) {
            Cache::forget("system_registry:{$registry->key}");
        });
    }
}
