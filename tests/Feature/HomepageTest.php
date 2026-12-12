<?php

use App\Enums\PropertyDeal;
use App\Enums\PropertyType;
use App\Models\Article;
use App\Models\Classified;
use App\Models\Property;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\Favorites;
use App\Services\HomepageData;
use App\Services\Settings;
use Illuminate\Support\Facades\File;

dataset('locales', [
    'ka' => ['/', 'ka'],
    'en' => ['/en', 'en'],
    'ru' => ['/ru', 'ru'],
]);

it('renders four hero category tiles and no tabbed search', function (string $url, string $locale) {
    app()->setLocale($locale);

    $urls = array_column(app(HomepageData::class)->categories(), 'url');

    $response = $this->get($url)->assertOk();
    $html = $response->getContent();

    expect(substr_count($html, 'data-category-tile'))->toBe(4)
        ->and(substr_count($html, 'id="categories-title"'))->toBe(1)
        ->and($html)->not->toContain('role="tablist"')
        ->and($html)->not->toContain('id="search-tab-hotels"')
        ->and($html)->not->toContain('name="check_in"');

    expect(preg_match('/<ul data-hero-categories\b[^>]*>.*?<\/ul>/s', $html, $list))->toBe(1);

    preg_match_all('/href="([^"]*)"/', $list[0], $hrefs);

    expect($hrefs[1])->toBe(array_map(fn (string $tileUrl): string => e($tileUrl), $urls));
})->with('locales');

it('plays one silent looping hero video', function () {
    foreach (['/', '/en', '/ru'] as $url) {
        $html = $this->get($url)->assertOk()->getContent();

        expect(substr_count($html, '<video'))->toBe(1)
            ->and($html)->toMatch('/<video\b[^>]*\bautoplay\b[^>]*\bmuted\b[^>]*\bloop\b[^>]*\bplaysinline\b/s')
            ->and($html)->toMatch('/<source\b[^>]*\bsrc="[^"]*media\/hero\.mp4\?v=\d+"[^>]*type="video\/mp4"/s');
    }
});

it('returns no hero video when the file is missing', function () {
    File::partialMock()->shouldReceive('isFile')->once()->with(public_path('media/hero.mp4'))->andReturn(false);

    expect(app(HomepageData::class)->heroVideo())->toBeNull();
});

it('renders the homepage in every locale', function (string $url, string $locale) {
    $this->get($url)
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'"', false)
        ->assertSee(__('home.hero.title', [], $locale))
        ->assertSee(__('home.hotels.title', [], $locale))
        ->assertSee(__('home.cta.button', [], $locale));
})->with('locales');

it('links every language version with hreflang alternates', function () {
    $this->get('/en?utm_source=newsletter')
        ->assertOk()
        ->assertSee('<link rel="alternate" hreflang="ka" href="'.url('/').'">', false)
        ->assertSee('<link rel="alternate" hreflang="en" href="'.url('/en').'">', false)
        ->assertSee('<link rel="alternate" hreflang="ru" href="'.url('/ru').'">', false)
        ->assertSee('<link rel="alternate" hreflang="x-default" href="'.url('/').'">', false);
});

it('keeps the query string when switching language', function () {
    $this->get('/en?utm_source=newsletter')
        ->assertOk()
        ->assertSee('href="'.url('/ru').'?utm_source=newsletter"', false)
        ->assertSee('href="'.url('/').'?utm_source=newsletter"', false);
});

it('marks the active language in the switcher', function (string $url, string $locale) {
    $html = $this->get($url)->getContent();

    expect($html)->toMatch('/hreflang="'.$locale.'"\s+lang="'.$locale.'"\s+aria-current="true"/');
})->with('locales');

it('returns 404 for unsupported locale prefixes', function () {
    $this->get('/de')->assertNotFound();
});

it('renders favorite buttons with the visitor\'s saved state', function () {
    $user = User::factory()->create();
    $hotels = Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->count(3)->create();
    Property::factory()->count(2)->create();
    app(Favorites::class)->toggle($user, $hotels[1]);

    $html = $this->actingAs($user)->get('/')->assertOk()->getContent();

    expect(preg_match_all('/data-favorite="property:\\d+"/', $html))->toBe(5)
        ->and(preg_match_all('/data-favorite="property:'.$hotels[1]->id.'"\\s+aria-pressed="true"/', $html))->toBe(1)
        ->and(preg_match_all('/data-favorite="[a-z_]+:\\d+"\\s+aria-pressed="true"/', $html))->toBe(1);
});

it('tags property cards with their deal for the segmented filter', function () {
    Property::factory()->count(2)->create(['deal' => PropertyDeal::Sale]);
    Property::factory()->create(['deal' => PropertyDeal::Rent]);

    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match_all('/data-segment="sale"/', $html))->toBe(2)
        ->and(preg_match_all('/data-segment="rent"/', $html))->toBe(1);
});

it('shows published listings from every module and nothing hidden', function () {
    $hotel = Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->create(['title' => ['ka' => 'Sunrise Inn', 'en' => 'Sunrise Inn']]);
    $draft = Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->draft()->create(['title' => ['ka' => 'Draft Palace', 'en' => 'Draft Palace']]);
    $expired = Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->create(['title' => ['ka' => 'Expired Lodge', 'en' => 'Expired Lodge'], 'expires_at' => now()->subDay()]);
    $property = Property::factory()->create(['title' => ['ka' => 'ბინა ზღვის ხედით', 'en' => 'Flat with a sea view']]);
    $classified = Classified::factory()->create(['title' => ['ka' => 'ველოსიპედი', 'en' => 'Road bike']]);
    $vacancy = Vacancy::factory()->create(['title' => ['ka' => 'მიმტანი', 'en' => 'Waiter']]);
    $article = Article::factory()->create(['title' => ['ka' => 'ახალი ბულვარი', 'en' => 'New boulevard']]);

    $this->get('/en')
        ->assertOk()
        ->assertSee('Sunrise Inn')
        ->assertSee('Flat with a sea view')
        ->assertSee('Road bike')
        ->assertSee('Waiter')
        ->assertSee('New boulevard')
        ->assertSee(localized_route('real-estate.show', [$hotel], 'en'), false)
        ->assertDontSee('Draft Palace')
        ->assertDontSee('Expired Lodge');
});

it('puts admin-picked hotels first, then promoted ones', function () {
    $plain = Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->create(['title' => ['ka' => 'Plain Hotel', 'en' => 'Plain Hotel'], 'promotion_level' => 0]);
    $vip = Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->create(['title' => ['ka' => 'Vip Hotel', 'en' => 'Vip Hotel']]);
    $vip->forceFill(['promotion_level' => 2])->save();
    $picked = Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->create(['title' => ['ka' => 'Picked Hotel', 'en' => 'Picked Hotel']]);
    app(Settings::class)->put(['homepage.featured_hotels' => [$picked->id]]);

    $names = array_column(app(HomepageData::class)->hotels(), 'title');

    expect($names)->toBe(['Picked Hotel', 'Vip Hotel', 'Plain Hotel']);
});

it('counts listings per category tile and caches the blocks until a listing changes', function () {
    Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->count(2)->create();
    Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->pending()->create();

    // The tile order follows the season, so the hotels tile is found by its icon.
    $hotels = fn (): array => collect(app(HomepageData::class)->categories())->firstWhere('icon', 'bed');
    expect($hotels()['count'])->toContain('2');

    Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->create();

    expect($hotels()['count'])->toContain('3');
});

it('slides the real estate cards sideways with a link to the full list', function () {
    Property::factory()->count(3)->create(['deal' => PropertyDeal::Sale]);

    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match('/<section[^>]*id="real-estate".*?<\/section>/s', $html, $section))->toBe(1)
        ->and($section[0])->toContain('data-carousel-track')
        ->and($section[0])->toContain('href="'.localized_route('real-estate.index').'"')
        ->and($section[0])->toContain(__('home.real_estate.all'))
        ->and($section[0])->toContain('data-base="'.localized_route('real-estate.index').'"')
        ->and($section[0])->not->toContain('@js')
        ->and(preg_match_all('/data-segment="sale"/', $section[0]))->toBe(3);
});

it('lists VIP listings first, then the newest, in each home block', function () {
    $old = Property::factory()->create(['title' => ['ka' => 'Old Flat', 'en' => 'Old Flat'], 'published_at' => now()->subDays(9)]);
    $new = Property::factory()->create(['title' => ['ka' => 'New Flat', 'en' => 'New Flat'], 'published_at' => now()->subDay()]);
    $vip = Property::factory()->create(['title' => ['ka' => 'Vip Flat', 'en' => 'Vip Flat'], 'published_at' => now()->subDays(20)]);
    $vip->forceFill(['promotion_level' => 1])->save();

    expect(array_column(app(HomepageData::class)->properties(), 'title'))->toBe(['Vip Flat', 'New Flat', 'Old Flat']);

    Classified::factory()->create(['title' => ['ka' => 'Old Bike', 'en' => 'Old Bike'], 'published_at' => now()->subDays(5)]);
    Classified::factory()->create(['title' => ['ka' => 'New Bike', 'en' => 'New Bike'], 'published_at' => now()->subHour()]);

    expect(array_column(app(HomepageData::class)->classifieds(), 'title'))->toBe(['New Bike', 'Old Bike']);
});
