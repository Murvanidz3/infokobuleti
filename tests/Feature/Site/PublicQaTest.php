<?php

use App\Enums\BannerSlot;
use App\Enums\CategoryModule;
use App\Enums\ReportReason;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Classified;
use App\Models\Property;
use App\Models\Report;
use App\Models\User;
use App\Services\LocaleRouter;
use App\Services\PriceFormatter;
use App\Services\Settings;
use App\Support\Listings\PublicCache;
use App\Support\Units;
use Illuminate\Support\Facades\Storage;

it('switches language from the current route and the request query only', function () {
    $this->get('/classifieds?q=Camry')->assertOk();

    $url = app(LocaleRouter::class)->switchUrl('en');

    expect($url)->toBe(url('/en/classifieds').'?q=Camry')
        ->and(substr_count($url, '?'))->toBe(1)
        ->and($url)->not->toContain('view=')
        ->and($url)->not->toContain('status=');
});

it('keeps an account page address when switching language', function () {
    $this->actingAs(User::factory()->create())->get('/account');

    $url = app(LocaleRouter::class)->switchUrl('en');

    expect($url)->not->toContain('view=')
        ->and(substr_count(parse_url($url, PHP_URL_QUERY) ? $url : $url.'?', '?'))->toBe(1)
        ->and($url)->toContain('/en/');
});

it('renders a live banner in each placement and hides inactive or expired ones', function () {
    Storage::disk('public')->put('banners/test.jpg', 'image');

    $banner = Banner::query()->create([
        'slot' => BannerSlot::HomeTop,
        'title' => ['ka' => 'TEST banner', 'en' => 'TEST banner', 'ru' => 'TEST banner'],
        'image_path' => 'banners/test.jpg',
        'url' => 'https://example.com/ad',
        'is_active' => true,
    ]);

    $this->get('/')->assertOk()->assertSee('TEST banner')->assertSee('https://example.com/ad', false);

    $banner->update(['is_active' => false]);
    PublicCache::bump();
    $this->get('/')->assertDontSee('TEST banner');

    $banner->update(['is_active' => true, 'slot' => BannerSlot::ListingSidebar, 'ends_at' => now()->subMinute()]);
    PublicCache::bump();
    $property = Property::factory()->published()->create();
    $this->get(localized_route('real-estate.show', [$property]))->assertOk()->assertDontSee('TEST banner');

    $banner->update(['ends_at' => null, 'slot' => BannerSlot::ListingResults]);
    PublicCache::bump();
    $this->get('/real-estate')->assertOk()->assertSee('TEST banner');
    $this->get('/search')->assertOk()->assertSee('TEST banner');
});

it('formats a classified mileage in the page locale', function () {
    $category = Category::factory()->module(CategoryModule::Classifieds)->create([
        'attribute_schema' => [
            ['key' => 'mileage', 'type' => 'number', 'label' => ['ka' => 'გარბენი', 'en' => 'Mileage', 'ru' => 'Пробег'], 'unit' => 'km'],
        ],
    ]);
    $classified = Classified::factory()->published()->create([
        'category_id' => $category->id,
        'attribute_values' => ['mileage' => 120000],
        'title' => ['ka' => 'მანქანა', 'en' => 'Car', 'ru' => 'Машина'],
    ]);

    app()->setLocale('ru');
    $number = app(PriceFormatter::class)->number(120000);

    $this->get(localized_route('classifieds.show', [$classified], 'ru'))
        ->assertOk()
        ->assertSee($number, false)
        ->assertSee(__('units.km', locale: 'ru'), false)
        ->assertDontSee('120000 km', false);
});

it('blocks an owner from reporting their own listing', function () {
    $owner = User::factory()->create();
    $property = Property::factory()->published()->for($owner)->create();

    $this->actingAs($owner)
        ->post(localized_route('report.store', ['type' => 'property', 'id' => $property->id]), ['reason' => ReportReason::Spam->value])
        ->assertForbidden();

    $this->get(localized_route('real-estate.show', [$property]))->assertDontSee(__('site.report.button'));

    $visitor = User::factory()->create();

    $this->actingAs($visitor)
        ->get(localized_route('real-estate.show', [$property]))
        ->assertSee(__('site.report.button'));

    $this->actingAs($visitor)
        ->post(localized_route('report.store', ['type' => 'property', 'id' => $property->id]), ['reason' => ReportReason::Spam->value])
        ->assertRedirect();

    expect(Report::query()->count())->toBe(1);

    auth()->logout();
    $this->get(localized_route('real-estate.show', [$property]))->assertSee(__('site.report.button'));
});

it('hides empty social and store links and links the cookies page', function () {
    $this->get('/')->assertOk()
        ->assertDontSee('aria-label="Facebook"', false)
        ->assertDontSee('App Store', false)
        ->assertSee(localized_route('pages.show', ['page' => 'cookies'], absolute: false), false);

    app(Settings::class)->put(['social.facebook' => 'https://facebook.com/infokobuleti']);
    app(Settings::class)->flush();

    $this->get('/')->assertSee('https://facebook.com/infokobuleti', false)->assertSee('aria-label="Facebook"', false);
});

it('formats sea distance from metres', function () {
    app()->setLocale('ka');

    expect(Units::distance(1961))->toBe(app(PriceFormatter::class)->number(1.961).' '.__('units.km'))
        ->and(Units::distance(400))->toBe(app(PriceFormatter::class)->number(400).' '.__('units.m'));
});
