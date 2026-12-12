@props([
    'title',
    'employer',
    'salary',
    'period',
    'type',
    'kind' => null,
    'seasonal' => false,
    'posted',
    'url' => '#',
    'promotion' => null,
    'logo' => null,
])

{{-- Card variant of the job row, for the home page jobs carousel. --}}
<article data-job-tile {{ $attributes->class(['group card-lift relative flex h-full flex-col rounded-card border bg-white p-5 shadow-card', 'border-coral' => $promotion, 'border-line' => ! $promotion]) }}>
    <div class="flex items-start justify-between gap-3">
        @if ($logo)
            <img src="{{ $logo }}" alt="" loading="lazy" class="size-12 shrink-0 rounded-button border border-line bg-white object-contain p-1">
        @else
            <span aria-hidden="true" class="grid size-12 shrink-0 place-items-center rounded-button bg-tab-jobs/12 text-[17px] font-bold text-tab-jobs">{{ strtoupper(mb_substr(trim($employer) !== '' ? $employer : $title, 0, 1)) }}</span>
        @endif
        <x-card.promotion-badge :promotion="$promotion" />
    </div>
    <h3 class="mt-4 line-clamp-2 text-[16px] leading-snug font-semibold text-navy">
        <a href="{{ $url }}" class="after:absolute after:inset-0">{{ $title }}</a>
    </h3>
    <p class="mt-1 truncate text-[13px] text-secondary">{{ $employer }}</p>
    <div class="mt-3 flex flex-wrap items-center gap-2">
        <x-badge :variant="$seasonal ? 'outline' : 'outline-tint'">{{ $type }}</x-badge>
        @if ($kind)
            <x-badge variant="outline">{{ $kind }}</x-badge>
        @endif
    </div>
    <div class="min-h-4 grow" aria-hidden="true"></div>
    <div class="flex items-end justify-between gap-3 border-t border-line pt-3.5">
        <span class="min-w-0">
            <span class="block truncate text-[17px] font-bold text-navy">{{ $salary }}</span>
            <span class="block text-[12.5px] text-secondary">{{ $period }}</span>
        </span>
        <span class="inline-flex shrink-0 items-center gap-[5px] text-[12.5px] text-secondary"><x-icon name="clock" :size="14" />{{ $posted }}</span>
    </div>
</article>
