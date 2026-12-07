<?php

namespace App\Support;

use App\Enums\BannerSlot;
use App\Models\Banner;
use App\Support\Listings\PublicCache;
use Illuminate\Support\Facades\Storage;

/**
 * Live banners for one placement. There is no per-locale image: the title is translated
 * and the picture is shared. Active means is_active and inside starts_at/ends_at.
 */
final class Banners
{
    /**
     * @return list<array{title: string, url: ?string, image: string}>
     */
    public static function forSlot(BannerSlot $slot): array
    {
        return PublicCache::remember('banners.'.$slot->value, function () use ($slot): array {
            return Banner::query()
                ->live()
                ->where('slot', $slot)
                ->orderBy('sort')
                ->orderBy('id')
                ->get()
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
        });
    }
}
