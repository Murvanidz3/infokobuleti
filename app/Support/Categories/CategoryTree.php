<?php

namespace App\Support\Categories;

use App\Models\Category;
use App\Support\Listings\PublicCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CategoryTree
{
    /**
     * Active categories of one module, keyed by id, with the current locale name.
     *
     * @return Collection<int, Category>
     */
    public static function nodes(string $module): Collection
    {
        $locale = app()->getLocale();

        // Redis refuses to restore objects (cache.serializable_classes is false), so the tree is
        // stored as plain rows and turned back into models on the way out.
        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember(
            self::key($module, $locale),
            PublicCache::TTL,
            fn (): array => Category::query()
                ->where('module', $module)
                ->where('is_active', true)
                ->orderBy('sort')
                ->orderBy('id')
                ->get()
                ->map(fn (Category $category): array => self::plainAttributes($category))
                ->all(),
        );

        return Category::hydrate($rows)->keyBy('id');
    }

    /**
     * @return list<int>
     */
    public static function selfAndDescendantIds(Category $category): array
    {
        $nodes = self::nodes($category->module->value);
        $ids = [$category->id];
        $frontier = [$category->id];

        while ($frontier !== []) {
            $next = [];

            foreach ($nodes as $node) {
                if (in_array($node->parent_id, $frontier, true)) {
                    $ids[] = $node->id;
                    $next[] = $node->id;
                }
            }

            $frontier = $next;
        }

        return $ids;
    }

    public static function flush(): void
    {
        foreach (['classifieds', 'vacancies', 'news', 'events'] as $module) {
            foreach (['ka', 'en', 'ru'] as $locale) {
                Cache::forget(self::key($module, $locale));
            }
        }

        PublicCache::bump();
    }

    /**
     * @return array<string, mixed>
     */
    private static function plainAttributes(Category $category): array
    {
        $attributes = json_decode(json_encode($category->getAttributes(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        return is_array($attributes) ? $attributes : [];
    }

    private static function key(string $module, string $locale): string
    {
        return "categories.tree.{$module}.{$locale}";
    }
}
