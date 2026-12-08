<?php

use App\Models\Article;
use App\Models\Classified;
use App\Models\Event;
use App\Models\Place;
use App\Models\Property;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @param  array<string, int>  $orders
 */
function attachGalleryOrder(Model&HasMedia $model, array $orders): void
{
    foreach ($orders as $fileName => $order) {
        $model->media()->create([
            'collection_name' => 'gallery',
            'name' => pathinfo($fileName, PATHINFO_FILENAME),
            'file_name' => $fileName,
            'mime_type' => 'image/jpeg',
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => 12,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
            'order_column' => $order,
        ]);
    }
}

/**
 * @param  list<string>  $fileNames
 */
function expectGalleryOrder(string $html, array $fileNames): void
{
    $positions = [];

    foreach ($fileNames as $fileName) {
        $position = strpos($html, $fileName);

        expect($position)->not->toBeFalse();

        $positions[] = $position;
    }

    $sorted = $positions;
    sort($sorted);

    expect($positions)->toBe($sorted);
}

it('shows a reordered gallery in order_column order on the public page', function (string $modelClass, string $route) {
    config(['seo.page_cache.enabled' => true, 'seo.page_cache.ttl' => 600]);

    /** @var Model&HasMedia $model */
    $model = $modelClass::factory()->published()->create();
    attachGalleryOrder($model, [
        'sort-ten.jpg' => 10,
        'sort-two.jpg' => 2,
        'sort-one.jpg' => 1,
    ]);

    $first = $this->get(localized_route($route, [$model]));

    $first->assertOk();
    expectGalleryOrder($first->getContent(), ['sort-one.jpg', 'sort-two.jpg', 'sort-ten.jpg']);

    $model = $model->fresh();
    expect($model)->toBeInstanceOf(HasMedia::class)
        ->and($model->getFirstMedia('gallery')?->file_name)->toBe('sort-one.jpg')
        ->and($model->coverUrl())->toContain('sort-one.jpg');

    foreach (['sort-ten.jpg' => 1, 'sort-two.jpg' => 2, 'sort-one.jpg' => 10] as $fileName => $order) {
        $media = $model->media()->where('file_name', $fileName)->first();
        expect($media)->toBeInstanceOf(Media::class);
        $media->order_column = $order;
        $media->save();
    }

    $second = $this->get(localized_route($route, [$model]));

    $second->assertOk();
    expectGalleryOrder($second->getContent(), ['sort-ten.jpg', 'sort-two.jpg', 'sort-one.jpg']);
    expect($model->fresh()->getFirstMedia('gallery')?->file_name)->toBe('sort-ten.jpg');
})->with([
    'property' => [Property::class, 'real-estate.show'],
    'classified' => [Classified::class, 'classifieds.show'],
    'vacancy' => [Vacancy::class, 'jobs.show'],
    'place' => [Place::class, 'guide.show'],
    'event' => [Event::class, 'events.show'],
    'article' => [Article::class, 'news.show'],
]);
