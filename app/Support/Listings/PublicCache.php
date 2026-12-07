<?php

namespace App\Support\Listings;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Short-lived cache for public listing blocks (homepage sections, counts). Every key carries a
 * version that any listing change bumps, so visitors never see a removed item for long.
 */
final class PublicCache
{
    private const string VERSION_KEY = 'public-cache.version';

    public const int TTL = 300;

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(string $key, Closure $callback, ?string $locale = null): mixed
    {
        return Cache::remember(self::key($key, $locale), self::TTL, $callback);
    }

    public static function key(string $key, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return 'public:'.self::version().":{$locale}:{$key}";
    }

    public static function bump(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    public static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
