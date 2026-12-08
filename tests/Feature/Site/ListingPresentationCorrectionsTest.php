<?php

use App\Enums\ApplyMethod;
use App\Enums\CategoryModule;
use App\Enums\ClassifiedOffer;
use App\Enums\ItemCondition;
use App\Enums\PricePeriod;
use App\Enums\PropertyDeal;
use App\Enums\PropertyType;
use App\Enums\VacationType;
use App\Livewire\Listings\ClassifiedIndex;
use App\Models\Category;
use App\Models\Classified;
use App\Models\Property;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\Account\OwnerListings;
use App\Services\PriceFormatter;
use App\Support\Listings\CardPresenter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('does not show a stored sea distance on the listing or its card', function () {
    $land = Property::factory()->published()->create([
        'type' => PropertyType::Land,
        'deal' => PropertyDeal::Sale,
        'title' => ['ka' => 'მიწის ნაკვეთი', 'en' => 'Plot', 'ru' => 'Участок'],
        'description' => ['ka' => 'სუფთა ნაკვეთი ბრტყელ ადგილას.', 'en' => 'A clear, level plot.', 'ru' => 'Ровный участок.'],
        'lat' => 41.82,
        'lng' => 41.78,
        'distance_to_sea_m' => 2000,
        'land_area_m2' => 800,
    ]);
    $stay = Property::factory()->published()->create([
        'type' => PropertyType::Apartment,
        'deal' => PropertyDeal::DailyRent,
        'vacation_type' => VacationType::Apartment,
        'title' => ['ka' => 'ბინა ზღვასთან', 'en' => 'Flat by the sea', 'ru' => 'Квартира у моря'],
        'description' => ['ka' => 'ნათელი ბინა სტუმრებისთვის.', 'en' => 'A bright flat for guests.', 'ru' => 'Светлая квартира для гостей.'],
        'distance_to_sea_m' => 80,
        'website' => 'https://stay.example',
    ]);

    expect(collect(app(CardPresenter::class)->property($stay)['features'])->pluck('icon'))->not->toContain('waves')
        ->and(collect(app(CardPresenter::class)->property($land)['features'])->pluck('text')->implode(' '))->not->toContain('ზღვამდე');

    $this->get(localized_route('real-estate.show', [$land]))
        ->assertOk()
        ->assertDontSee('ზღვამდე')
        ->assertDontSee('2 კმ');

    $this->get(localized_route('real-estate.show', [$stay]))
        ->assertOk()
        ->assertDontSee('ზღვამდე')
        ->assertSee('https://stay.example');
});

it('uses the land-area label on a land card and the yard label on a house', function () {
    $land = Property::factory()->published()->create([
        'type' => PropertyType::Land,
        'deal' => PropertyDeal::Sale,
        'land_area_m2' => 800,
        'area_m2' => null,
        'rooms' => null,
        'floor' => null,
        'total_floors' => null,
        'title' => ['ka' => 'ნაკვეთი', 'en' => 'Plot', 'ru' => 'Участок'],
    ]);
    $house = Property::factory()->published()->create([
        'type' => PropertyType::House,
        'deal' => PropertyDeal::Sale,
        'land_area_m2' => 400,
        'floor' => null,
        'total_floors' => null,
        'title' => ['ka' => 'სახლი', 'en' => 'House', 'ru' => 'Доმ'],
    ]);

    $cards = app(CardPresenter::class);
    $landText = collect($cards->property($land)['features'])->pluck('text')->implode(' ');
    $houseText = collect($cards->property($house)['features'])->pluck('text')->implode(' ');

    expect($landText)->toContain(__('listing.land_area', ['value' => '800']))
        ->and($landText)->not->toContain('ეზო')
        ->and($houseText)->toContain(__('listing.yard', ['value' => '400']));

    $this->get(localized_route('real-estate.index'))
        ->assertOk()
        ->assertSee(__('listing.land_area', ['value' => '800']), false);
});

it('names the classified category in the heading, breadcrumb and title', function () {
    $transport = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => null,
        'slug' => 'transport',
        'name' => ['ka' => 'ტრანსპორტი', 'en' => 'Transport', 'ru' => 'Транспорт'],
    ]);
    $cars = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => $transport->id,
        'slug' => 'cars',
        'name' => ['ka' => 'ავტომობილები', 'en' => 'Cars', 'ru' => 'Автомобили'],
    ]);

    $this->get('/classifieds?category=cars')
        ->assertOk()
        ->assertSee('<title>ავტომობილები · infokobuleti</title>', false)
        ->assertSee('<h1', false)
        ->assertSee('ავტომობილები')
        ->assertSee('ტრანსპორტი')
        ->assertSee(localized_route('classifieds.index', ['category' => $transport->slug]), false);

    $this->get('/en/classifieds?category='.$cars->slug)
        ->assertOk()
        ->assertSee('<title>Cars · infokobuleti</title>', false)
        ->assertSee('Cars')
        ->assertSee('Transport');

    $this->get('/ru/classifieds?category='.$cars->slug)
        ->assertOk()
        ->assertSee('Автомобили')
        ->assertSee('Транспорт');
});

it('hides condition on a service or rental card when the category is not loaded', function (ClassifiedOffer $offer) {
    $category = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'slug' => $offer->value.'-card',
        'classified_offer' => $offer->value,
        'name' => ['ka' => 'კატეგორია', 'en' => 'Category', 'ru' => 'Категория'],
    ]);
    $classified = Classified::factory()->published()->create([
        'category_id' => $category->id,
        'condition' => ItemCondition::Used,
        'price' => 60,
        'price_period' => null,
        'negotiable' => false,
    ]);
    $classified->unsetRelations();
    $classified->load(['media', 'location']);

    $bare = app(CardPresenter::class)->classified($classified);

    expect($classified->relationLoaded('category'))->toBeFalse()
        ->and($bare['meta'])->not->toContain(ItemCondition::Used->getLabel());

    $classified->load('category.parent');
    $loaded = app(CardPresenter::class)->classified($classified);

    expect($loaded['meta'])->not->toContain(ItemCondition::Used->getLabel())
        ->and(app(CardPresenter::class)->classifiedPrice($classified))->not->toContain('/');
})->with([
    'service' => ClassifiedOffer::Service,
    'rental' => ClassifiedOffer::Rental,
]);

it('shows condition on a goods card when its category is loaded', function () {
    $category = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'slug' => 'goods-card',
        'classified_offer' => ClassifiedOffer::Goods,
        'name' => ['ka' => 'ნივთები', 'en' => 'Goods', 'ru' => 'Вещи'],
    ]);
    $classified = Classified::factory()->published()->create([
        'category_id' => $category->id,
        'condition' => ItemCondition::Used,
        'negotiable' => false,
    ]);
    $classified->load(['media', 'location', 'category']);

    expect(app(CardPresenter::class)->classified($classified)['meta'])->toContain(ItemCondition::Used->getLabel());
});

it('shows the category name on a card from the classified index', function () {
    $root = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => null,
        'slug' => 'sport-root',
        'name' => ['ka' => 'სპორტი', 'en' => 'Sport', 'ru' => 'Спорт'],
    ]);
    $child = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => $root->id,
        'slug' => 'bicycles',
        'name' => ['ka' => 'ველოსიპედები', 'en' => 'Bicycles', 'ru' => 'Велосипеды'],
    ]);
    Classified::factory()->published()->create([
        'category_id' => $child->id,
        'title' => ['ka' => 'სამთო ველოსიპედი', 'en' => 'Mountain bike', 'ru' => 'Горный велосипед'],
        'negotiable' => false,
        'condition' => null,
    ]);

    $items = Livewire::test(ClassifiedIndex::class)->viewData('items');

    expect($items)->toHaveCount(1)
        ->and($items[0]['meta'])->toContain('ველოსიპედები')
        ->and($items[0]['title'])->toBe('სამთო ველოსიპედი');
});

it('hides a zero view count and labels a positive one', function () {
    $quiet = Classified::factory()->published()->create(['title' => ['ka' => 'ჩუმი', 'en' => 'Quiet', 'ru' => 'Тихо']]);
    $quiet->forceFill(['views_count' => 0])->save();
    $seen = Classified::factory()->published()->create(['title' => ['ka' => 'ნანახი', 'en' => 'Seen', 'ru' => 'Просмотрено']]);
    $seen->forceFill(['views_count' => 4])->save();

    $this->get(localized_route('classifieds.show', [$quiet]))
        ->assertOk()
        ->assertDontSee(__('site.detail.views', ['count' => 0]));

    $this->get(localized_route('classifieds.show', [$seen]))
        ->assertOk()
        ->assertSee(__('site.detail.views', ['count' => 4]));
});

it('uses one yes word and hides condition on a service preview', function () {
    $services = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'slug' => 'momsaxureba',
        'classified_offer' => ClassifiedOffer::Service,
        'attribute_schema' => [
            ['key' => 'customs_cleared', 'type' => 'boolean', 'label' => ['ka' => 'განბაჟებული', 'en' => 'Cleared', 'ru' => 'Растаможен']],
        ],
    ]);
    $classified = Classified::factory()->published()->create([
        'category_id' => $services->id,
        'condition' => ItemCondition::Used,
        'attribute_values' => ['customs_cleared' => true],
        'price' => 60,
        'price_period' => PricePeriod::Day,
        'description' => ['ka' => 'ვასუფთავებთ ბინებს და ეზოებს.', 'en' => 'We clean flats.', 'ru' => 'Убираем квартиры.'],
        'title' => ['ka' => 'დალაგება', 'en' => 'Cleaning', 'ru' => 'Уборка'],
    ]);

    $this->get(localized_route('classifieds.show', [$classified]))
        ->assertOk()
        ->assertSee(__('site.filters.yes'))
        ->assertSee('განბაჟებული')
        ->assertDontSee(ItemCondition::Used->getLabel())
        ->assertSee(__('listing.per_day'), false);
});

it('shows a vacancy contact, apply address and uploaded photo', function () {
    Storage::fake('public');
    $vacancy = Vacancy::factory()->published()->create([
        'apply_method' => ApplyMethod::Email,
        'apply_email' => 'jobs@example.com',
        'contact_name' => 'ნინო ბერიძე',
        'title' => ['ka' => 'მიმტანი', 'en' => 'Waiter', 'ru' => 'Официант'],
    ]);
    $vacancy->addMedia(UploadedFile::fake()->image('team.jpg', 800, 600))->toMediaCollection('gallery');

    $this->get(localized_route('jobs.show', [$vacancy]))
        ->assertOk()
        ->assertSee('jobs@example.com')
        ->assertSee('ნინო ბერიძე')
        ->assertSee('<img', false);

    $phone = Vacancy::factory()->published()->create([
        'apply_method' => ApplyMethod::Phone,
        'apply_phone' => '+995555112233',
        'title' => ['ka' => 'მზარეული', 'en' => 'Cook', 'ru' => 'Повар'],
    ]);

    $this->get(localized_route('jobs.show', [$phone]))
        ->assertOk()
        ->assertSee('+995555112233')
        ->assertSee(__('site.apply.by_phone'));
});

it('labels a vacation listing as vacation in the owner list', function () {
    $owner = User::factory()->create();
    $stay = Property::factory()->published()->create([
        'user_id' => $owner->id,
        'type' => PropertyType::Apartment,
        'deal' => PropertyDeal::DailyRent,
        'vacation_type' => VacationType::Apartment,
    ]);
    $sale = Property::factory()->published()->create([
        'user_id' => $owner->id,
        'type' => PropertyType::Apartment,
        'deal' => PropertyDeal::Sale,
        'vacation_type' => null,
    ]);

    $this->actingAs($owner);
    $rows = collect(app(OwnerListings::class)->rows([$stay, $sale]))->keyBy('id');

    expect($rows[$stay->id]['module'])->toBe(__('nav.hotels'))
        ->and($rows[$sale->id]['module'])->toBe(__('account.types.property'));
});

it('formats classified mileage in each locale', function () {
    $category = Category::factory()->module(CategoryModule::Classifieds)->create([
        'attribute_schema' => [
            ['key' => 'mileage', 'type' => 'number', 'label' => ['ka' => 'გარბენი', 'en' => 'Mileage', 'ru' => 'Пробег'], 'unit' => 'km'],
        ],
    ]);
    $classified = Classified::factory()->published()->create([
        'category_id' => $category->id,
        'attribute_values' => ['mileage' => 98000],
        'title' => ['ka' => 'მანქანა', 'en' => 'Car', 'ru' => 'Машина'],
    ]);

    foreach (['ka', 'en', 'ru'] as $locale) {
        app()->setLocale($locale);

        $this->get(localized_route('classifieds.show', [$classified], $locale))
            ->assertOk()
            ->assertSee(app(PriceFormatter::class)->number(98000).' '.__('units.km'), false)
            ->assertDontSee('98000 km', false);
    }
});

it('hides the published date and the view count when a listing is not published', function () {
    $owner = User::factory()->create();
    $draft = Property::factory()->pending()->create([
        'user_id' => $owner->id,
        'views_count' => 0,
        'published_at' => null,
        'title' => ['ka' => 'გამოუქვეყნებელი ბინა', 'en' => 'Unpublished flat', 'ru' => 'Неопубликованная квартира'],
    ]);

    $this->actingAs($owner)
        ->get(localized_route('real-estate.show', [$draft]))
        ->assertOk()
        ->assertDontSee(__('site.detail.published', ['date' => '—']), false)
        ->assertDontSee(__('site.detail.views', ['count' => 0]), false);

    $published = Property::factory()->published()->create([
        'views_count' => 4,
        'published_at' => '2026-12-01 12:00:00',
    ]);

    $this->get(localized_route('real-estate.show', [$published]))
        ->assertOk()
        ->assertSee(__('site.detail.published', ['date' => '01.12.2026']), false)
        ->assertSee(__('site.detail.views', ['count' => 4]), false);
});
