<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Photo gallery with the design's image sizes, all WebP and queued. The first item by
 * order_column is the cover.
 */
trait HasMediaGallery
{
    use InteractsWithMedia {
        media as unorderedMedia;
        loadMedia as unsortedLoadMedia;
    }

    /**
     * Spatie's relation has no ORDER BY, so an eager load follows insertion order.
     * Admin reorders photos by order_column; every reader of this relation must follow that.
     *
     * @return MorphMany<Media, $this>
     */
    public function media(): MorphMany
    {
        return $this->unorderedMedia()->orderBy('order_column')->orderBy('id');
    }

    /**
     * Numeric order_column, then id. A plain sort treats the column as a string, so item 10
     * lands between 1 and 2.
     *
     * @return MediaCollection<int, Media>
     */
    public function loadMedia(string $collectionName): MediaCollection
    {
        $media = $this->unsortedLoadMedia($collectionName);

        return new MediaCollection(
            $media->sortBy(fn (Media $item): array => [(int) $item->order_column, (int) $item->getKey()])->values()->all(),
        );
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/avif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (['thumb' => 400, 'card' => 800, 'large' => 1600] as $name => $width) {
            $this->addMediaConversion($name)
                ->performOnCollections('gallery')
                ->fit(Fit::Max, $width, $width * 2)
                ->format('webp')
                ->quality(80);
        }

        $this->addMediaConversion('placeholder')
            ->performOnCollections('gallery')
            ->fit(Fit::Max, 32, 64)
            ->blur(8)
            ->format('webp')
            ->quality(40);
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $url = $this->getFirstMediaUrl('gallery', $conversion);

        return $url === '' ? null : $url;
    }
}
