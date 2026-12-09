<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SiteSetting extends Model
{
    public const DEFAULT_SEASON = '2025-2026';

    protected static array $memoryCache = [];

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, static::$memoryCache)) {
            return static::$memoryCache[$key] ?? $default;
        }

        try {
            $value = Cache::rememberForever("site_setting:{$key}", function () use ($key) {
                return static::query()->where('key', $key)->value('value');
            });
            static::$memoryCache[$key] = $value;

            return $value ?? $default;
        } catch (Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        static::$memoryCache[$key] = $value;
        Cache::forever("site_setting:{$key}", $value);
    }

    public static function currentSeason(): string
    {
        return (string) (static::getValue('current_season', self::DEFAULT_SEASON) ?: self::DEFAULT_SEASON);
    }
}
