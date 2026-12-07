<?php

namespace Database\Seeders;

use App\Enums\ClassifiedOffer;
use App\Models\Category;
use App\Support\Categories\CategoryTree;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MarketCategorySeeder extends Seeder
{
    private const MODULE = 'classifieds';

    /**
     * Old demo slugs that stay, mapped onto the transport branch.
     *
     * @var array<string, string>
     */
    private const TRANSPORT_CHILDREN = [
        'cars' => 'car',
        'motorcycles' => 'bike',
        'auto-parts' => 'wrench',
    ];

    public function run(): void
    {
        $tree = json_decode((string) file_get_contents(__DIR__.'/data/mymarket/categories.json'), true, flags: JSON_THROW_ON_ERROR);
        $marketSlugs = $this->slugs($tree);
        $kept = ['transport', ...array_keys(self::TRANSPORT_CHILDREN)];

        foreach ($marketSlugs as $slug) {
            if (in_array($slug, $kept, true)) {
                throw new \RuntimeException("Market slug [{$slug}] collides with the transport branch.");
            }
        }

        $schemas = $this->carSchema();
        $icons = $this->rootIcons();

        Category::withoutEvents(function () use ($tree, $marketSlugs, $kept, $schemas, $icons): void {
            DB::transaction(function () use ($tree, $marketSlugs, $kept, $schemas, $icons): void {
                $this->retireOldSlugs($marketSlugs, $kept);

                $sort = 1;
                foreach ($tree as $node) {
                    $this->upsert($node, null, $sort, $icons);
                    $sort++;
                }

                $transport = $this->store('transport', null, 0, 1, [
                    'ka' => 'ტრანსპორტი',
                    'en' => 'Transport',
                    'ru' => 'Транспорт',
                ], 'car');

                $labels = [
                    'cars' => ['ka' => 'ავტომობილები', 'en' => 'Cars', 'ru' => 'Автомобили'],
                    'motorcycles' => ['ka' => 'მოტოციკლები და სკუტერები', 'en' => 'Motorcycles & Scooters', 'ru' => 'Мотоциклы и скутеры'],
                    'auto-parts' => ['ka' => 'ავტონაწილები', 'en' => 'Auto Parts', 'ru' => 'Автозапчасти'],
                ];

                $childSort = 0;
                foreach (self::TRANSPORT_CHILDREN as $slug => $icon) {
                    $this->store($slug, $transport->id, $childSort, 2, $labels[$slug], $icon, $schemas[$slug] ?? null);
                    $childSort++;
                }
            });
        });

        CategoryTree::flush();
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return list<string>
     */
    private function slugs(array $nodes): array
    {
        $slugs = [];

        foreach ($nodes as $node) {
            $slugs[] = $node['slug'];
            $slugs = [...$slugs, ...$this->slugs($node['children'] ?? [])];
        }

        return $slugs;
    }

    /**
     * @param  list<string>  $marketSlugs
     * @param  list<string>  $kept
     */
    private function retireOldSlugs(array $marketSlugs, array $kept): void
    {
        Category::query()
            ->where('module', self::MODULE)
            ->whereNotIn('slug', [...$marketSlugs, ...$kept])
            ->where('slug', 'not like', 'legacy-%')
            ->orderBy('id')
            ->each(function (Category $category): void {
                $category->update([
                    'slug' => 'legacy-'.$category->slug,
                    'is_active' => false,
                    'source_id' => null,
                ]);
            });
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, string>  $icons
     */
    private function upsert(array $node, ?int $parentId, int $sort, array $icons): void
    {
        $level = (int) $node['level'];
        $name = $node['name'];
        $name['ru'] = ($name['ru'] ?? '') !== '' ? $name['ru'] : $name['ka'];

        $category = $this->store(
            $node['slug'],
            $parentId,
            $sort,
            $level,
            $name,
            $icons[$node['slug']] ?? ($level === 1 ? 'tag' : null),
            sourceId: (int) $node['id'],
        );

        foreach ($node['children'] ?? [] as $index => $child) {
            $this->upsert($child, $category->id, $index, $icons);
        }
    }

    /**
     * @param  array{ka: string, en: string, ru: string}  $name
     * @param  array<string, mixed>|null  $schema
     */
    private function store(string $slug, ?int $parentId, int $sort, int $level, array $name, ?string $icon, ?array $schema = null, ?int $sourceId = null): Category
    {
        $category = Category::query()->firstOrNew(['module' => self::MODULE, 'slug' => $slug]);

        $category->fill([
            'parent_id' => $parentId,
            'name' => $name,
            'icon' => $icon,
            'sort' => $sort,
            'level' => $level,
            'source_id' => $sourceId,
            'is_active' => true,
        ]);

        if ($schema !== null) {
            $category->attribute_schema = $schema;
        }

        $category->classified_offer = match ($slug) {
            'momsaxureba', 'services' => ClassifiedOffer::Service,
            'gaqiraveba' => ClassifiedOffer::Rental,
            default => $category->classified_offer,
        };

        $category->save();

        return $category;
    }

    /**
     * @return array<string, array<string, mixed>|null>
     */
    private function carSchema(): array
    {
        $schemas = [];

        foreach (require __DIR__.'/data/categories.php' as $module => $nodes) {
            if ($module !== self::MODULE) {
                continue;
            }

            foreach ($nodes as $node) {
                if ($node['slug'] !== 'transport') {
                    continue;
                }

                foreach ($node['children'] ?? [] as $child) {
                    $schemas[$child['slug']] = $child['schema'] ?? null;
                }
            }
        }

        return $schemas;
    }

    /**
     * @return array<string, string>
     */
    private function rootIcons(): array
    {
        return [
            'saaxalwlo-produqcia' => 'star',
            'teleponebi-da-aqsesuarebi' => 'phone',
            'eleqtronika-teqnika' => 'monitor',
            'sayopacxovrebo-teqnika' => 'monitor',
            'saxli-da-baghi' => 'house',
            'aveji' => 'sofa',
            'mshenebloba-da-remonti' => 'wrench',
            'momsaxureba' => 'briefcase',
            'gaqiraveba' => 'key',
            'nadiroba-da-tevzaoba' => 'flag',
            'musikaluri-instrumentebi' => 'star',
            'sabavshvo' => 'users',
            'silamaze-da-tavis-movla' => 'heart',
            'janmrteloba-da-medicina' => 'plus',
            'sporti-da-dasveneba' => 'sun',
            'cxovelebi' => 'heart',
            'xelovneba-da-sakoleqcio' => 'image',
            'wignebi-da-kancelaria' => 'file',
            'biznesi-da-danadgarebi' => 'briefcase',
            'soplis-meurneoba' => 'sun',
            'tansacmeli-da-aqsesuarebi-2' => 'tag',
        ];
    }
}
