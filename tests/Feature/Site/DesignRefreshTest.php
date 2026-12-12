<?php

use App\Enums\CategoryModule;
use App\Enums\PropertyDeal;
use App\Models\Category;
use App\Models\Classified;
use App\Models\Property;
use App\Models\Vacancy;
use App\Services\HomepageData;
use App\Services\PriceFormatter;
use App\Support\Listings\CardPresenter;
use App\Support\Listings\PublicCache;
use Illuminate\Support\Facades\Blade;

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
        ->and($html)->toContain('name="deal"')
        ->and($html)->toContain('name="type[0]"')
        ->and($html)->not->toContain('name="location"')
        ->and($html)->not->toContain('name="price_max"')
        ->and($html)->not->toContain('shadow-overlay-compact');
})->with([
    'ka' => ['/', 'ka'],
    'en' => ['/en', 'en'],
    'ru' => ['/ru', 'ru'],
]);

it('fits the four hero sections in one row of coloured tiles on phones', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match('/<fieldset class="([^"]+)">/', $html, $fieldset))->toBe(1)
        ->and($fieldset[1])->toContain('grid-cols-4')
        ->and($fieldset[1])->not->toContain('overflow-x-auto')
        ->and(substr_count($html, 'peer-checked:bg-tab-'))->toBe(4);
});

it('gives phones a lighter hero clip that is visible from the start so it can autoplay', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match('/<video x-data="heroVideo"([^>]*)>/s', $html, $video))->toBe(1)
        ->and($video[1])->not->toContain('opacity-0')
        ->and($video[1])->toContain('autoplay')
        ->and($video[1])->toContain('muted')
        ->and($video[1])->toContain('playsinline')
        ->and($html)->toMatch('/<source src="[^"]*media\/hero-mobile\.mp4\?v=\d+" type="video\/mp4" media="\(max-width: 767px\)">/');
});

it('lets the hero fill the first phone screen', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('max-md:min-h-[calc(100svh-var(--bottom-bar,0px))]')
        ->and($html)->not->toContain('data-hero-categories');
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

it('draws a compact event row with the date tile and time and price on one line', function () {
    $html = view('components.card.event', [
        'tag' => 'Concerts', 'title' => 'Jazz evening', 'day' => '13', 'month' => 'Dec',
        'when' => 'Sunday, 20:00', 'venue' => 'Palace hall', 'price' => 'from ₾30', 'variant' => 'compact',
    ])->render();

    expect($html)->toContain('data-event-compact')
        ->and($html)->toContain('bg-coral-tint')
        ->and($html)->toContain('Sunday, 20:00 · from ₾30')
        ->and($html)->not->toContain('aspect-16/9');
});

it('shows the employer initial when a job has no logo, and a single meta line in the compact row', function () {
    $job = [
        'title' => 'Baker', 'employer' => 'Adjarian House', 'salary' => '₾1 500', 'period' => 'a month',
        'type' => 'Full time', 'posted' => '2 days ago',
    ];

    $compact = view('components.card.job', [...$job, 'variant' => 'compact'])->render();
    $full = view('components.card.job', $job)->render();

    expect($compact)->toContain('text-tab-jobs')
        ->and($compact)->toMatch('/>\s*A\s*<\/span>/')
        ->and($compact)->toContain('Adjarian House · Full time')
        ->and($compact)->not->toContain('2 days ago')
        ->and($full)->toContain('2 days ago');
});

it('puts the promotion pill at the bottom of the card photo and the type on a light badge', function () {
    $html = view('components.card.property', [
        'badge' => 'Apartment', 'price' => '$78,000', 'title' => 'Flat', 'location' => 'Centre', 'promotion' => 'super_vip',
    ])->render();

    expect($html)->toContain('absolute bottom-3 left-3')
        ->and($html)->toContain('bg-white/95')
        ->and($html)->toContain(__('enums.promotion_type.super_vip'));
});

it('gives each hero section its own choices: deal and type, stay type, or category', function () {
    Category::factory()->create(['module' => CategoryModule::Classifieds, 'parent_id' => null, 'name' => 'Bikes', 'slug' => 'bikes', 'is_active' => true]);
    Category::factory()->create(['module' => CategoryModule::Vacancies, 'parent_id' => null, 'name' => 'Kitchen', 'slug' => 'kitchen', 'is_active' => true]);
    PublicCache::bump();

    $filters = app(HomepageData::class)->searchFilters();
    $html = view('components.hero.search-panel', [
        'categories' => [
            ['key' => 'real_estate', 'name' => 'Real estate', 'url' => '#'],
            ['key' => 'vacation', 'name' => 'Stays', 'url' => '#'],
            ['key' => 'market', 'name' => 'Market', 'url' => '#'],
            ['key' => 'jobs', 'name' => 'Jobs', 'url' => '#'],
        ],
        'filters' => $filters,
    ])->render();

    expect($filters['marketCategories'])->toHaveKey('bikes')
        ->and($filters['jobCategories'])->toHaveKey('kitchen')
        ->and($filters['deals'])->not->toHaveKey(PropertyDeal::DailyRent->value)
        ->and(substr_count($html, 'data-hero-filter="real_estate"'))->toBe(2)
        ->and(substr_count($html, 'data-hero-filter="vacation"'))->toBe(1)
        ->and(substr_count($html, 'data-hero-filter="market"'))->toBe(1)
        ->and(substr_count($html, 'data-hero-filter="jobs"'))->toBe(1)
        ->and($html)->toContain('value="bikes"')
        ->and($html)->toContain('value="kitchen"')
        ->and($html)->not->toContain('name="location"');
});

it('fits the real estate deal buttons inside a phone screen', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match('/<div role="group" aria-label="[^"]*" class="([^"]*max-md:grid[^"]*)">/', $html, $group))->toBe(1)
        ->and($group[1])->toContain('max-md:w-full')
        ->and($group[1])->toContain('max-md:auto-cols-fr');
});

it('lays the header over the hero clip on the home page only', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match('/<header x-data="siteHeader"[^>]*>/s', $html, $header))->toBe(1)
        ->and($header[0])->toContain('data-overlay="true"')
        ->and($header[0])->toContain('data-[over=true]:bg-transparent')
        ->and($header[0])->toContain('md:data-[over=true]:backdrop-blur-[12px]')
        ->and($html)->toContain('max-md:-mt-16')
        ->and($html)->toContain('md:-mt-[78px]');

    $plain = Blade::render('<x-header />');

    expect($plain)->not->toContain('data-overlay="true"');
});

it('slides the latest listings and jobs sideways in two columns', function () {
    Classified::factory()->count(2)->create();
    Vacancy::factory()->count(2)->create();

    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match('/<div aria-labelledby="classifieds-title" role="region" x-data="carousel"[^>]*>/', $html))->toBe(1)
        ->and(preg_match('/<div id="jobs" aria-labelledby="jobs-title" role="region" x-data="carousel"[^>]*>/', $html))->toBe(1)
        ->and(substr_count($html, 'data-job-tile'))->toBe(2)
        ->and($html)->toContain('@min-[30rem]:basis-');
});

it('lets the guide places slide sideways on phones only', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match('/<div data-guide-track class="([^"]+)">/', $html, $track))->toBe(1)
        ->and($track[1])->toContain('max-md:overflow-x-auto')
        ->and($track[1])->toContain('lg:grid-cols-[1.3fr_1fr_1fr]');
});

it('shows the weather without the sea water and gives each info card its own colour', function () {
    $html = $this->get('/')->assertOk()->getContent();

    foreach (['sun', 'mint', 'sea', 'violet'] as $tone) {
        expect($html)->toContain('data-info-widget="'.$tone.'"');
    }

    expect($html)->not->toContain('ზღვის წყალი')
        ->and(__('home.events.title'))->toBe('სეზონური ივენთები');
});
