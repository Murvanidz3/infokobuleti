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
    'variant' => 'default',
])

@php($compact = $variant === 'compact')

<a href="{{ $url }}" {{ $attributes->class(['flex gap-4', $compact ? 'items-center' : 'items-start', 'border-t border-line px-5 py-4 transition-colors duration-200 first:border-t-0 hover:bg-surface-alt']) }}>
    @if ($logo)
        <img src="{{ $logo }}" alt="" loading="lazy" class="size-12 shrink-0 rounded-button border border-line bg-white object-contain p-1">
    @else
        <span aria-hidden="true" class="grid size-12 shrink-0 place-items-center rounded-button bg-tab-jobs/12 text-[17px] font-bold text-tab-jobs">{{ mb_strtoupper(mb_substr(trim($employer) !== '' ? $employer : $title, 0, 1)) }}</span>
    @endif
    <span class="min-w-0 flex-1">
        <span class="flex min-w-0 items-center gap-2"><span class="truncate text-[15px] font-semibold text-navy">{{ $title }}</span><x-card.promotion-badge :promotion="$promotion" /></span>
        <span class="mt-[3px] block truncate text-[13px] text-secondary">{{ $compact ? implode(' · ', array_filter([$employer, $type])) : $employer }}</span>
        @unless ($compact)
        <span class="mt-2 flex flex-wrap items-center gap-2.5">
            @if ($kind)
                <x-badge variant="outline">{{ $kind }}</x-badge>
            @endif
            <x-badge :variant="$seasonal ? 'outline' : 'outline-tint'">{{ $type }}</x-badge>
            <span class="inline-flex items-center gap-[5px] text-[12.5px] text-secondary"><x-icon name="clock" :size="14" />{{ $posted }}</span>
        </span>
        @endunless
    </span>
    <span class="shrink-0 text-right">
        <span class="block text-[15px] font-bold whitespace-nowrap text-navy">{{ $salary }}</span>
        <span class="mt-[3px] block text-[12.5px] text-secondary">{{ $period }}</span>
    </span>
</a>
