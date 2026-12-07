<?php

use App\Enums\CategoryModule;
use App\Enums\PropertyCondition;
use App\Enums\PropertyDeal;
use App\Enums\PropertyType;
use App\Listings\Registry;
use App\Models\Category;
use App\Models\Classified;
use App\Models\Property;
use App\Support\Categories\CategoryTree;
use Database\Seeders\MarketCategorySeeder;

it('imports the market tree once and keeps the transport cars schema', function () {
    $news = Category::factory()->create(['module' => CategoryModule::News, 'slug' => 'local-news']);

    $this->seed(MarketCategorySeeder::class);
    $active = Category::query()->where('module', CategoryModule::Classifieds)->where('is_active', true)->count();

    $this->seed(MarketCategorySeeder::class);

    $cars = Category::query()->where('module', CategoryModule::Classifieds)->where('slug', 'cars')->firstOrFail();
    $sticker = Category::query()->where('slug', 'stikeri')->firstOrFail();
    $transport = Category::query()->where('slug', 'transport')->firstOrFail();

    expect(Category::query()->where('module', CategoryModule::Classifieds)->where('is_active', true)->count())->toBe($active)
        ->and($active)->toBe(1530)
        ->and($transport->parent_id)->toBeNull()
        ->and($transport->sort)->toBe(0)
        ->and($cars->parent_id)->toBe($transport->id)
        ->and(collect($cars->attribute_schema)->pluck('key')->all())->toContain('make', 'year', 'mileage')
        ->and($sticker->getTranslation('name', 'ru'))->toBe($sticker->getTranslation('name', 'ka'))
        ->and($sticker->getTranslation('name', 'ru'))->not->toBe('')
        ->and(Category::query()->find($news->id)?->slug)->toBe('local-news')
        ->and(Category::query()->where('module', CategoryModule::News)->count())->toBe(1);
});

it('counts published listings in every descendant of a market root', function () {
    $root = Category::factory()->create(['module' => CategoryModule::Classifieds, 'slug' => 'phones', 'parent_id' => null, 'is_active' => true]);
    $child = Category::factory()->create(['module' => CategoryModule::Classifieds, 'slug' => 'apple', 'parent_id' => $root->id, 'is_active' => true]);
    Classified::factory()->create(['category_id' => $child->id]);

    expect(CategoryTree::selfAndDescendantIds($root))->toBe([$root->id, $child->id]);
});

it('flags classifieds that still need a leaf category', function () {
    $legacy = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'slug' => 'legacy-phones',
        'is_active' => false,
    ]);
    $row = Classified::factory()->create(['category_id' => $legacy->id]);
    $current = Classified::factory()->create();

    expect(Classified::query()->needsCategory()->pluck('id')->all())->toBe([$row->id])
        ->and(Classified::query()->needsCategory()->whereKey($current->id)->exists())->toBeFalse();
});

it('keeps mortgage and new build as options without rewriting stored rows', function () {
    $property = Property::factory()->create([
        'deal' => PropertyDeal::Sale,
        'type' => PropertyType::Apartment,
        'condition' => PropertyCondition::NeedsRenovation,
    ]);

    expect(PropertyDeal::Mortgage->value)->toBe('mortgage')
        ->and(PropertyType::NewBuild->value)->toBe('new_build')
        ->and($property->fresh()->deal)->toBe(PropertyDeal::Sale)
        ->and($property->condition)->toBe(PropertyCondition::NeedsRenovation);
});

it('does not ask for rooms or floors on land', function () {
    $names = new Registry()->forForm('property', [
        'rubric' => 'real_estate',
        'deal' => PropertyDeal::Sale->value,
        'property_type' => PropertyType::Land->value,
    ])->visibleFieldNames([
        'rubric' => 'real_estate',
        'deal' => PropertyDeal::Sale->value,
        'property_type' => PropertyType::Land->value,
    ]);

    expect($names)->not->toContain('rooms', 'bedrooms', 'bathrooms', 'floor', 'total_floors');
});

it('backs up listing tables to json without printing the database password', function () {
    Category::factory()->create();

    $this->artisan('db:table-backup', ['--tables' => 'categories'])
        ->assertSuccessful()
        ->expectsOutputToContain('listings-');

    $files = glob(storage_path('app/backups/listings-*.json')) ?: [];
    expect($files)->not->toBeEmpty();

    $contents = (string) file_get_contents($files[array_key_last($files)]);
    $password = (string) config('database.connections.pgsql.password');

    expect($contents)->toContain('"categories"');

    if ($password !== '') {
        expect($contents)->not->toContain($password);
    }
});
