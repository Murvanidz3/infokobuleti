<?php

use App\Enums\CategoryModule;
use App\Enums\PropertyDeal;
use App\Models\Category;
use App\Models\Classified;
use App\Models\Property;
use App\Services\HomepageData;
use App\Services\PriceFormatter;
use App\Support\Listings\CardPresenter;
use App\Support\Listings\PublicCache;

it('rounds converted prices to whole lari, and to thousands from 10 000', function () {
    expect(CardPresenter::roundApprox(202004.4))->toBe(202000.0)
        ->and(CardPresenter::roundApprox(9999.6))->toBe(10000.0)
        ->and(CardPresenter::roundApprox(450.4))->toBe(450.0);

    $property = Property::factory()->create(['deal' => PropertyDeal::Sale, 'currency' => 'USD']);
    $property->price_gel = 202004.4;

    expect(app(CardPresenter::class)->property($property)['converted'])
        ->toBe(__('listing.approx', ['price' => app(PriceFormatter::class)->format(202000)]));
});

it('marks a promoted card with the pill only and labels a card without photos', function () {
    $html = view('components.card.property', [
        'badge' => 'Apartment', 'price' => '$78,000', 'title' => 'Flat', 'location' => 'Centre', 'promotion' => 'vip',
    ])->render();

    expect($html)->not->toContain('border-coral')
        ->and($html)->toContain(__('enums.promotion_type.vip'))
        ->and($html)->toContain(__('site.image.no_photo'));
});

it('shows the bottom navigation on ordinary pages with add listing in the middle', function (string $url) {
    $html = $this->get($url)->assertOk()->getContent();

    expect($html)->toContain('aria-label="'.e(__('nav.bottom.label')).'"')
        ->and($html)->toContain('aria-label="'.e(__('nav.add_listing')).'"')
        ->and($html)->toContain(__('nav.bottom.saved'));
})->with(['/', '/en/real-estate', '/ru/classifieds']);

it('puts the price with the contact card and a call bar on listing pages instead of the bottom navigation', function (string $class, string $route) {
    $item = $class::factory()->create();

    $html = $this->get(localized_route($route, [$item]))->assertOk()->getContent();

    expect($html)->not->toContain('aria-label="'.e(__('nav.bottom.label')).'"')
        ->and($html)->toContain(__('site.owner.call'))
        ->and(substr_count($html, 'phoneReveal('))->toBe(2);
})->with([
    'property' => [Property::class, 'real-estate.show'],
    'classified' => [Classified::class, 'classifieds.show'],
]);

it('searches one of the four sections from the hero, opening its list page', function (string $url, string $locale) {
    app()->setLocale($locale);

    $html = $this->get($url)->assertOk()->getContent();

    expect(substr_count($html, 'name="hero-scope"'))->toBe(4)
        ->and($html)->toContain('<legend class="sr-only">'.e(__('home.search.scope')).'</legend>')
        ->and(preg_match('/<form action="([^"]+)" x-bind:action="targets\[scope\]\.action"/', $html, $form))->toBe(1)
        ->and(html_entity_decode($form[1]))->toBeIn([localized_route('real-estate.index'), localized_route('classifieds.index'), localized_route('jobs.index')])
        ->and($html)->toContain('name="q"')
        ->and($html)->toContain('name="price_max"')
        ->and($html)->not->toContain('shadow-overlay-compact');
})->with([
    'ka' => ['/', 'ka'],
    'en' => ['/en', 'en'],
    'ru' => ['/ru', 'ru'],
]);

it('shows the four sections as cards under the hero', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match('/<ul data-hero-categories\b[^>]*>(.*?)<\/ul>/s', $html, $list))->toBe(1)
        ->and(substr_count($list[1], 'data-category-tile'))->toBe(4)
        ->and($list[1])->toContain('text-tab-realestate')
        ->and($list[1])->not->toContain('backdrop-blur');
});

it('lists market categories with listings only, busiest first', function () {
    $busy = Category::factory()->module(CategoryModule::Classifieds)->create(['parent_id' => null]);
    $quiet = Category::factory()->module(CategoryModule::Classifieds)->create(['parent_id' => null]);
    $empty = Category::factory()->module(CategoryModule::Classifieds)->create(['parent_id' => null]);
    Classified::factory()->count(3)->create(['category_id' => $busy->id]);
    Classified::factory()->create(['category_id' => $quiet->id]);
    PublicCache::bump();

    $names = array_column(app(HomepageData::class)->marketRoots(), 'name');

    expect($names)->not->toContain((string) $empty->name)
        ->and(array_search((string) $busy->name, $names, true))->toBeLessThan(array_search((string) $quiet->name, $names, true));
});
