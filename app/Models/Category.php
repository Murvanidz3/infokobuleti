<?php

namespace App\Models;

use App\Enums\CategoryModule;
use App\Enums\ClassifiedOffer;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\LogsStaffActivity;
use App\Support\AttributeSchema;
use App\Support\Categories\CategoryTree;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[Fillable(['parent_id', 'module', 'name', 'slug', 'icon', 'sort', 'level', 'source_id', 'attribute_schema', 'classified_offer', 'is_active'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasSlug, HasTranslations, LogsStaffActivity;

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'module' => CategoryModule::class,
            'classified_offer' => ClassifiedOffer::class,
            'attribute_schema' => 'array',
            'is_active' => 'boolean',
            'level' => 'integer',
            'source_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Category $category): void {
            if ($category->module !== CategoryModule::Classifieds) {
                return;
            }

            $parentLevel = $category->parent_id
                ? (int) (Category::query()->whereKey($category->parent_id)->value('level') ?: 1)
                : 0;

            $category->level = $parentLevel + 1;
        });

        static::saved(fn () => CategoryTree::flush());
        static::deleted(fn () => CategoryTree::flush());
    }

    /**
     * Goods, unless this category or an ancestor says otherwise. A null column inherits.
     */
    public function classifiedOffer(): ClassifiedOffer
    {
        $category = $this;

        for ($depth = 0; $depth < 8 && $category !== null; $depth++) {
            if ($category->classified_offer instanceof ClassifiedOffer) {
                return $category->classified_offer;
            }

            if ($category->parent_id === null) {
                break;
            }

            $category = $category->relationLoaded('parent')
                ? $category->parent
                : static::query()->find($category->parent_id);
        }

        return ClassifiedOffer::Goods;
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }

    /**
     * @return HasMany<Classified, $this>
     */
    public function classifieds(): HasMany
    {
        return $this->hasMany(Classified::class);
    }

    /**
     * @return HasMany<Vacancy, $this>
     */
    public function vacancies(): HasMany
    {
        return $this->hasMany(Vacancy::class);
    }

    /**
     * @return HasMany<Article, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * The category's own schema, or the nearest ancestor's when it has none.
     */
    public function schema(): AttributeSchema
    {
        $category = $this;

        for ($depth = 0; $depth < 8 && $category !== null && blank($category->attribute_schema); $depth++) {
            if ($category->parent_id === null) {
                break;
            }

            $category = $category->relationLoaded('parent')
                ? $category->getRelation('parent')
                : static::query()->find($category->parent_id);
        }

        if (! $category instanceof self) {
            return new AttributeSchema([]);
        }

        return new AttributeSchema($category->attribute_schema ?? []);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeForModule(Builder $query, CategoryModule $module): void
    {
        $query->where('module', $module);
    }

    /**
     * @return Builder<static>
     */
    protected function slugQuery(): Builder
    {
        return static::query()->where('module', $this->module);
    }
}
