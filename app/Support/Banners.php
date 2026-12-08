<?php

namespace App\Support;

use App\Enums\BannerSlot;
use App\Models\Banner;
use App\Support\Listings\PublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Live banners for one placement. There is no per-locale image: the title is translated
 * and the picture is shared. Active means is_active and inside starts_at/ends_at.
 *
 * The payload is cached for at most five minutes, and only until the next start or end
 * time, so a banner does not linger after ends_at or stay hidden after starts_at.
 */
final class Banners
{
    /**
     * @return list<array{title: string, url: ?string, image: string}>
     */
    public static function forSlot(BannerSlot $slot): array
    {
        $key = PublicCache::key('banners.'.$slot->value);
        $cached = Cache::get($key);

        if (
            is_array($cached)
            && is_int($cached['until'] ?? null)
            && $cached['until'] > now()->getTimestamp()
            && is_array($cached['items'] ?? null)
        ) {
            return self::items($cached['items']);
        }

        $built = self::build($slot);
        Cache::put($key, $built, PublicCache::TTL);

        return $built['items'];
    }

    /**
     * @return array{until: int, items: list<array{title: string, url: ?string, image: string}>}
     */
    private static function build(BannerSlot $slot): array
    {
        $now = now();
        $banners = Banner::query()
            ->where('slot', $slot)
            ->where('is_active', true)
            ->where(fn (Builder $query): Builder => $query->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $until = $now->copy()->addSeconds(PublicCache::TTL)->getTimestamp();

        foreach ($banners as $banner) {
            foreach ([$banner->starts_at, $banner->ends_at] as $boundary) {
                if ($boundary !== null && $boundary->greaterThan($now)) {
                    $until = min($until, $boundary->getTimestamp());
                }
            }
        }

        $items = $banners
            ->filter(fn (Banner $banner): bool => $banner->starts_at === null || $banner->starts_at->lessThanOrEqualTo($now))
            ->map(function (Banner $banner): ?array {
                if (blank($banner->image_path)) {
                    return null;
                }

                $url = $banner->url;

                return [
                    'title' => (string) $banner->title,
                    'url' => is_string($url) && $url !== '' && $url !== '#' ? $url : null,
                    'image' => Storage::disk('public')->url($banner->image_path),
                ];
            })
            ->filter()
            ->values()
            ->all();

        return ['until' => $until, 'items' => $items];
    }

    /**
     * @param  array<mixed>  $items
     * @return list<array{title: string, url: ?string, image: string}>
     */
    private static function items(array $items): array
    {
        $ready = [];

        foreach ($items as $item) {
            if (! is_array($item) || ! is_string($item['title'] ?? null) || ! is_string($item['image'] ?? null)) {
                continue;
            }

            $ready[] = [
                'title' => $item['title'],
                'url' => is_string($item['url'] ?? null) ? $item['url'] : null,
                'image' => $item['image'],
            ];
        }

        return $ready;
    }
}
