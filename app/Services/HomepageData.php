<?php

namespace App\Services;

use App\Enums\CategoryModule;
use App\Enums\PlaceType;
use App\Enums\PropertyDeal;
use App\Enums\PropertyType;
use App\Enums\SiteFeature;
use App\Enums\VacationType;
use App\Models\Article;
use App\Models\Category;
use App\Models\Classified;
use App\Models\Event;
use App\Models\Place;
use App\Models\Property;
use App\Models\Vacancy;
use App\Services\Info\UsefulInfo;
use App\Support\Categories\CategoryTree;
use App\Support\Features;
use App\Support\Listings\CardPresenter;
use App\Support\Listings\ListingQuery;
use App\Support\Listings\PublicCache;
use App\View\Components\Icon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Homepage blocks from real listings: curated and promoted items first, cached for five minutes
 * (and dropped as soon as a listing changes, see PublicCache). The per-visitor "saved" state is
 * applied after the cache.
 */
class HomepageData
{
    public function __construct(
        private CardPresenter $cards,
        private PriceFormatter $price,
        private Settings $settings,
        private Favorites $favorites,
        private UsefulInfo $info,
    ) {}

    /**
     * @return list<array{key: string, name: string, count: string, icon: string, url: string}>
     */
    public function categories(): array
    {
        $counts = PublicCache::remember('home.counts', fn (): array => [
            'real_estate' => ListingQuery::public(Property::query()->realEstate())->count(),
            'vacation' => ListingQuery::public(Property::query()->vacation())->count(),
            'jobs' => ListingQuery::public(Vacancy::query())->count(),
            'market' => ListingQuery::public(Classified::query())->count(),
        ], 'all');

        $tiles = [
            'real_estate' => ['listings', 'building', localized_route('real-estate.index')],
            'vacation' => ['listings', 'bed', daily_rent_hotels_url()],
            'jobs' => ['vacancies', 'briefcase', localized_route('jobs.index')],
            'market' => ['listings', 'tag', localized_route('classifieds.index')],
        ];

        if (Features::active(SiteFeature::SeasonalHome) && $this->season() === 'winter') {
            $tiles = array_merge(array_intersect_key($tiles, array_flip(['real_estate', 'jobs', 'market'])), $tiles);
        }

        return array_map(fn (string $key, array $tile): array => [
            'key' => $key,
            'name' => __('site.home.categories.'.$key),
            'count' => trans_choice('ui.counts.'.$tile[0], $counts[$key], ['count' => $this->price->number($counts[$key])]),
            'icon' => $tile[1],
            'url' => $tile[2],
        ], array_keys($tiles), $tiles);
    }

    /**
     * Choices for the hero search, one set per section: deal and property type for real estate,
     * stay type for vacation, top-level categories for the market and for jobs.
     *
     * @return array{deals: array<string, string>, propertyTypes: array<string, string>, vacationTypes: array<string, string>, marketCategories: array<string, string>, jobCategories: array<string, string>}
     */
    public function searchFilters(): array
    {
        return PublicCache::remember('home.search-filters', fn (): array => [
            'deals' => collect(PropertyDeal::options())->only([
                PropertyDeal::Sale->value,
                PropertyDeal::Rent->value,
                PropertyDeal::Mortgage->value,
            ])->all(),
            'propertyTypes' => collect(PropertyType::options())->only([
                PropertyType::Apartment->value,
                PropertyType::House->value,
                PropertyType::NewBuild->value,
                PropertyType::Land->value,
                PropertyType::Commercial->value,
            ])->all(),
            'vacationTypes' => VacationType::options(),
            'marketCategories' => $this->rootCategories(CategoryModule::Classifieds),
            'jobCategories' => $this->rootCategories(CategoryModule::Vacancies),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function rootCategories(CategoryModule $module): array
    {
        return Category::query()->forModule($module)->whereNull('parent_id')->where('is_active', true)->orderBy('sort')->get()
            ->mapWithKeys(fn (Category $category): array => [$category->slug => (string) $category->name])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function hotels(): array
    {
        return $this->withSaved(PublicCache::remember('home.hotels.'.Property::rotationSeed(), fn (): array => $this->curated(
            Property::query()->vacation(),
            'homepage.featured_hotels',
            8,
            withPaidSlots: true,
        )->map(fn (Property $property): array => $this->cards->property($property))->all()));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function properties(): array
    {
        return $this->withSaved(PublicCache::remember('home.properties.'.Property::rotationSeed(), fn (): array => $this->curated(
            Property::query()->realEstate(), 'homepage.featured_properties', 12,
        )->map(fn (Property $property): array => $this->cards->property($property))->all()));
    }

    /**
     * @return list<array<string, mixed>>
     */
    /**
     * Market roots (the packaged tree plus Transport) that have published listings, busiest first.
     *
     * @return list<array{total: int, name: string, count: string, icon: string, url: string}>
     */
    public function marketRoots(): array
    {
        return PublicCache::remember('home.market-roots', function (): array {
            return Category::query()
                ->where('module', CategoryModule::Classifieds)
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->orderBy('sort')
                ->orderBy('id')
                ->get()
                ->map(function (Category $root): array {
                    $count = ListingQuery::public(Classified::query())
                        ->whereIn('category_id', CategoryTree::selfAndDescendantIds($root))
                        ->count();

                    return [
                        'total' => $count,
                        'name' => (string) $root->name,
                        'count' => trans_choice('ui.counts.listings', $count, ['count' => $this->price->number($count)]),
                        'icon' => Icon::has($root->icon) ? (string) $root->icon : 'tag',
                        'url' => localized_route('classifieds.index', ['category' => $root->slug]),
                    ];
                })
                // Busiest first; a category with nothing in it only sends people to an empty page.
                ->filter(fn (array $root): bool => $root['total'] > 0)
                ->sortByDesc('total')
                ->values()
                ->all();
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function classifieds(): array
    {
        return $this->withSaved(PublicCache::remember('home.classifieds.'.Classified::rotationSeed(), fn (): array => ListingQuery::public(Classified::query())
            ->with(['media', 'location', 'category.parent.parent'])
            ->orderByPromotionRotating()
            ->limit(10)
            ->get()
            ->map(fn (Classified $classified): array => $this->cards->classified($classified))
            ->all()));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function jobs(): array
    {
        return PublicCache::remember('home.jobs.'.Vacancy::rotationSeed(), fn (): array => ListingQuery::public(Vacancy::query())
            ->with(['location', 'businessProfile.media'])
            ->orderByPromotionRotating()
            ->limit(10)
            ->get()
            ->map(fn (Vacancy $vacancy): array => $this->cards->job($vacancy))
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function guide(): array
    {
        return PublicCache::remember('home.guide', fn (): array => ListingQuery::public(Place::query())
            ->with(['media', 'location'])
            ->whereIn('type', [PlaceType::Beach, PlaceType::Sight, PlaceType::Nature, PlaceType::Museum])
            ->orderByRaw('rating_avg desc nulls last')
            ->limit(5)
            ->get()
            ->map(fn (Place $place): array => $this->cards->guide($place))
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function usefulInfo(): array
    {
        return $this->info->data();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function news(): array
    {
        return PublicCache::remember('home.news', fn (): array => ListingQuery::public(Article::query())
            ->with(['media', 'category'])
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Article $article): array => $this->cards->news($article))
            ->all());
    }

    /**
     * "summer" (May-September) or "winter", unless the admin fixed one in Homepage settings.
     */
    public function season(): string
    {
        $season = $this->settings->get('homepage.season', 'auto');

        return in_array($season, ['summer', 'winter'], true) ? $season : (in_array(now()->month, [5, 6, 7, 8, 9], true) ? 'summer' : 'winter');
    }

    /**
     * Homepage blocks in order. Summer puts the resort first (hotels, sea and weather, guide,
     * events); winter puts real estate, classifieds and jobs first. Without the seasonal switch
     * the original order stays.
     *
     * @return list<string>
     */
    public function sections(): array
    {
        if (! Features::active(SiteFeature::SeasonalHome)) {
            return ['hotels', 'real-estate', 'market', 'guide', 'info', 'news'];
        }

        return $this->season() === 'summer'
            ? ['hotels', 'info', 'guide', 'events', 'real-estate', 'market', 'news']
            : ['real-estate', 'market', 'hotels', 'events', 'guide', 'info', 'news'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function events(): array
    {
        return PublicCache::remember('home.events', fn (): array => ListingQuery::public(Event::query())
            ->with(['media', 'location', 'category', 'place'])
            ->upcoming()
            ->limit(10)
            ->get()
            ->map(fn (Event $event): array => $this->cards->event($event))
            ->all());
    }

    public function heroImage(): ?string
    {
        $season = $this->season();

        $path = $this->settings->get("homepage.hero.{$season}") ?? $this->settings->get('homepage.hero.summer');

        return is_string($path) && $path !== '' ? Storage::disk('public')->url($path) : null;
    }

    /**
     * Versioned URL of the looping hero clip, or null when it has not been published.
     */
    public function heroVideo(): ?string
    {
        $path = public_path('media/hero.mp4');

        if (! File::isFile($path)) {
            return null;
        }

        return asset('media/hero.mp4').'?v='.File::lastModified($path);
    }

    /**
     * Versioned URL of the lighter square clip for phones, or null when it has not been published.
     */
    public function heroVideoMobile(): ?string
    {
        $path = public_path('media/hero-mobile.mp4');

        if (! File::isFile($path)) {
            return null;
        }

        return asset('media/hero-mobile.mp4').'?v='.File::lastModified($path);
    }

    /**
     * Admin-picked items in their order, then paid homepage slots (hotels), then promoted ones
     * taking turns, up to $limit.
     *
     * @template TModel of Property
     *
     * @param  Builder<TModel>  $query
     * @return Collection<int, TModel>
     */
    private function curated(Builder $query, string $setting, int $limit, bool $withPaidSlots = false): Collection
    {
        $picked = array_values(array_filter(array_map('intval', (array) $this->settings->get($setting, []))));
        $relations = ['media', 'location', 'businessProfile.media'];

        $featured = $picked === [] ? new Collection : ListingQuery::public(clone $query)->with($relations)->whereKey($picked)->get()
            ->sortBy(fn (Model $model): int|false => array_search($model->getKey(), $picked, true))
            ->values();

        if ($withPaidSlots && $featured->count() < $limit) {
            $featured = $featured->merge(
                ListingQuery::public(clone $query)->with($relations)
                    ->whereKeyNot($featured->modelKeys())
                    ->featuredOnHome()
                    ->orderByRaw('md5(id::text || ?)', [(string) Property::rotationSeed()])
                    ->limit($limit - $featured->count())
                    ->get(),
            );
        }

        $rest = ListingQuery::public($query)->with($relations)
            ->whereKeyNot($featured->modelKeys())
            ->orderByPromotionRotating()
            ->limit(max(0, $limit - $featured->count()))
            ->get();

        /** @var Collection<int, TModel> $items */
        $items = $featured->merge($rest)->take($limit)->values();

        return $items;
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return list<array<string, mixed>>
     */
    private function withSaved(array $cards): array
    {
        return array_map(fn (array $card): array => [...$card, 'saved' => $this->favorites->isSavedKey((string) $card['favorite'])], $cards);
    }
}
