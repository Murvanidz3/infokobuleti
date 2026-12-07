<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The admin gallery field stores paths on the media disk. Existing photos keep their path
 * (reorder updates order_column); new uploads are copied into the gallery collection so the
 * same conversions the public site uses are generated. Photos left out of the list are removed.
 */
final class GallerySync
{
    /**
     * @return list<string>
     */
    public static function state(Model $record): array
    {
        if (! method_exists($record, 'getMedia')) {
            return [];
        }

        return $record->getMedia('gallery')
            ->map(fn (Media $media): string => $media->getPathRelativeToRoot())
            ->values()
            ->all();
    }

    /**
     * @param  array<array-key, mixed>  $paths
     */
    public static function apply(Model $record, array $paths): void
    {
        if (! method_exists($record, 'addMediaFromDisk') || ! method_exists($record, 'getMedia')) {
            return;
        }

        $disk = (string) config('media-library.disk_name', 'public');
        $existing = $record->getMedia('gallery')->keyBy(fn (Media $media): string => $media->getPathRelativeToRoot());
        $kept = [];
        $order = 1;

        foreach (array_values($paths) as $path) {
            if (! is_string($path) || $path === '') {
                continue;
            }

            $media = $existing->get($path);

            if (! $media instanceof Media) {
                if (! Storage::disk($disk)->exists($path)) {
                    continue;
                }

                $media = $record->addMediaFromDisk($path, $disk)->toMediaCollection('gallery');
            }

            $media->order_column = $order++;
            $media->save();
            $kept[] = $media->getKey();
        }

        $record->getMedia('gallery')
            ->reject(fn (Media $media): bool => in_array($media->getKey(), $kept, true))
            ->each(fn (Media $media) => $media->delete());
    }
}
