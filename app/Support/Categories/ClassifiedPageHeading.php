<?php

namespace App\Support\Categories;

use App\Enums\CategoryModule;
use App\Models\Category;
use App\Services\Seo\MetaTemplates;

/**
 * Title and breadcrumbs for /classifieds, including the selected category and its ancestors.
 */
final class ClassifiedPageHeading
{
    /**
     * @return array{title: string, documentTitle: string, breadcrumbs: list<array{label: string, url?: string}>}
     */
    public static function forSlug(?string $slug): array
    {
        if (! filled($slug)) {
            return self::forCategory(null);
        }

        $category = Category::query()
            ->forModule(CategoryModule::Classifieds)
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with(['parent.parent.parent'])
            ->first();

        return self::forCategory($category);
    }

    /**
     * @return array{title: string, documentTitle: string, breadcrumbs: list<array{label: string, url?: string}>}
     */
    public static function forCategory(?Category $category): array
    {
        $crumbs = [
            ['label' => __('nav.home'), 'url' => localized_route('home')],
        ];

        if ($category === null) {
            $crumbs[] = ['label' => __('nav.classifieds')];

            return [
                'title' => __('site.classifieds.title'),
                'documentTitle' => __('site.classifieds.title').' · '.MetaTemplates::SITE,
                'breadcrumbs' => $crumbs,
            ];
        }

        $crumbs[] = ['label' => __('nav.classifieds'), 'url' => localized_route('classifieds.index')];

        $chain = self::chain($category);
        $last = array_key_last($chain);

        foreach ($chain as $index => $node) {
            $item = ['label' => (string) $node->name];

            if ($index !== $last) {
                $item['url'] = localized_route('classifieds.index', ['category' => $node->slug]);
            }

            $crumbs[] = $item;
        }

        $title = (string) $category->name;

        return [
            'title' => $title,
            'documentTitle' => $title.' · '.MetaTemplates::SITE,
            'breadcrumbs' => $crumbs,
        ];
    }

    /**
     * @return list<Category>
     */
    private static function chain(Category $category): array
    {
        $chain = [];
        $node = $category;

        for ($depth = 0; $depth < 8 && $node !== null; $depth++) {
            array_unshift($chain, $node);

            if ($node->parent_id === null) {
                break;
            }

            $node = $node->relationLoaded('parent')
                ? $node->parent
                : Category::query()->find($node->parent_id);
        }

        return $chain;
    }
}
