<?php

namespace App\Models\Concerns;

use App\Enums\PromotionType;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Keeps promotion_level / promoted_until / bumped_at in sync with the promotions table so list
 * pages can sort with one indexed ORDER BY.
 *
 * @property int $promotion_level
 * @property Carbon|null $promoted_until
 * @property Carbon|null $bumped_at
 */
trait Promotable
{
    public function initializePromotable(): void
    {
        $this->mergeCasts([
            'promotion_level' => 'integer',
            'promoted_until' => 'datetime',
            'bumped_at' => 'datetime',
        ]);
    }

    /**
     * @return MorphMany<Promotion, $this>
     */
    public function promotions(): MorphMany
    {
        return $this->morphMany(Promotion::class, 'promotable');
    }

    /**
     * Super VIP > VIP > last bump > published date.
     *
     * @param  Builder<static>  $query
     */
    public function scopeOrderByPromotion(Builder $query): void
    {
        $query->orderByDesc($this->qualifyColumn('promotion_level'))
            ->orderByRaw($this->qualifyColumn('bumped_at').' DESC NULLS LAST')
            ->orderByDesc($this->qualifyColumn('published_at'));
    }

    /**
     * Super VIP > VIP, then publish date. A bump does not move a listing up. A missing
     * published_at falls back to created_at, and null dates sort last (Postgres DESC is NULLS FIRST).
     *
     * @param  Builder<static>  $query
     */
    public function scopeOrderByNewest(Builder $query): void
    {
        $published = $this->qualifyColumn('published_at');
        $created = $this->qualifyColumn('created_at');

        $query->orderByDesc($this->qualifyColumn('promotion_level'))
            ->orderByRaw("coalesce({$published}, {$created}) desc nulls last");
    }

    /**
     * Same order, but promoted items take turns: within each level they are shuffled by a seed
     * that changes every few minutes (config payments.rotation_minutes), so every VIP gets the
     * homepage's first slots in turn.
     *
     * @param  Builder<static>  $query
     */
    public function scopeOrderByPromotionRotating(Builder $query, ?int $seed = null): void
    {
        $seed ??= self::rotationSeed();

        $query->orderByDesc($this->qualifyColumn('promotion_level'))
            ->orderByRaw('case when '.$this->qualifyColumn('promotion_level').' > 0 then md5('.$this->qualifyColumn('id').'::text || ?) end', [(string) $seed])
            ->orderByRaw($this->qualifyColumn('bumped_at').' DESC NULLS LAST')
            ->orderByRaw('coalesce('.$this->qualifyColumn('published_at').', '.$this->qualifyColumn('created_at').') desc nulls last');
    }

    /**
     * Listings with a running homepage slot (featured hotel).
     *
     * @param  Builder<static>  $query
     */
    public function scopeFeaturedOnHome(Builder $query): void
    {
        $query->whereHas('promotions', fn (Builder $promotions) => $promotions->where('type', PromotionType::FeaturedHome->value)->active());
    }

    public static function rotationSeed(): int
    {
        return intdiv(now()->getTimestamp(), max(1, (int) config('payments.rotation_minutes', 10)) * 60);
    }

    public function refreshPromotionCache(): void
    {
        $active = $this->promotions()->active()->get();

        $ranked = $active->filter(fn (Promotion $promotion): bool => $promotion->type->level() > 0);
        $lastBump = $this->promotions()->where('type', PromotionType::Bump)->whereNull('cancelled_at')->max('starts_at');

        $this->forceFill([
            'promotion_level' => (int) $ranked->max(fn (Promotion $promotion): int => $promotion->type->level()),
            'promoted_until' => $ranked->max('ends_at'),
            'bumped_at' => $lastBump,
        ])->saveQuietly();
    }
}
