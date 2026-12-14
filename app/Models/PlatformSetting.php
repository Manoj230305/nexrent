<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PlatformSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
    ];

    private static ?array $memoryCache = null;

    public static function clearCache(): void
    {
        self::$memoryCache = null;
    }

    public static function allCached(): array
    {
        if (self::$memoryCache !== null) {
            return self::$memoryCache;
        }

        if (! Schema::hasTable('platform_settings')) {
            return [];
        }

        self::$memoryCache = self::query()
            ->pluck('value', 'key')
            ->all();

        return self::$memoryCache;
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = self::allCached();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $val = self::getValue($key);
        if ($val === null) {
            return $default;
        }

        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public static function setValue(string $key, mixed $value, string $type = 'string'): void
    {
        $stored = is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? '');

        self::updateOrCreate(
            ['key' => $key],
            ['value' => $stored, 'type' => $type]
        );

        self::clearCache();
    }

    public static function requireOwnerApproval(): bool
    {
        return self::getBool('require_owner_approval', true);
    }

    public static function requireListingApproval(): bool
    {
        return self::getBool('require_listing_approval', true);
    }
}
