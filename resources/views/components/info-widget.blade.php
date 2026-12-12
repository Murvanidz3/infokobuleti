@props(['icon', 'label', 'tone' => 'plain'])

@php
    // Each home info card gets its own soft colour: warm for weather, green for money, blue for the airport, violet for trains.
    $tones = [
        'plain' => ['card' => 'border-line bg-white', 'icon' => 'bg-line text-navy', 'mark' => 'text-navy/5'],
        'sun' => ['card' => 'border-[#f6d2b4] bg-[linear-gradient(140deg,#fff6ee_0%,#ffe4cf_100%)]', 'icon' => 'bg-sun text-white shadow-[0_6px_16px_-6px_#e8703a]', 'mark' => 'text-sun/15'],
        'mint' => ['card' => 'border-[#c3e5d8] bg-[linear-gradient(140deg,#f0faf6_0%,#d6f0e6_100%)]', 'icon' => 'bg-tab-realestate text-white shadow-[0_6px_16px_-6px_#2e7d6b]', 'mark' => 'text-tab-realestate/12'],
        'sea' => ['card' => 'border-[#c4dbef] bg-[linear-gradient(140deg,#f0f6fc_0%,#d7e8f6_100%)]', 'icon' => 'bg-sea text-white shadow-[0_6px_16px_-6px_#2f6f9f]', 'mark' => 'text-sea/12'],
        'violet' => ['card' => 'border-[#d8ccef] bg-[linear-gradient(140deg,#f6f2fc_0%,#e5dcf6_100%)]', 'icon' => 'bg-tab-jobs text-white shadow-[0_6px_16px_-6px_#6a4f9e]', 'mark' => 'text-tab-jobs/12'],
    ];
    $style = $tones[$tone] ?? $tones['plain'];
@endphp

<div data-info-widget="{{ $tone }}" {{ $attributes->class(['relative isolate flex min-h-[148px] flex-col overflow-hidden rounded-tile border p-5 transition-[translate,box-shadow] duration-250 motion-safe:hover:-translate-y-0.5 hover:shadow-card-soft', $style['card']]) }}>
    <x-icon :name="$icon" :size="120" :stroke="1.25" class="pointer-events-none absolute -right-5 -bottom-6 -z-10 {{ $style['mark'] }}" />
    <div class="flex items-center gap-2.5 text-[13.5px] font-semibold text-navy">
        <span class="grid size-[38px] shrink-0 place-items-center rounded-full {{ $style['icon'] }}"><x-icon :name="$icon" :size="19" /></span>
        {{ $label }}
    </div>
    <div class="mt-auto pt-4">
        {{ $slot }}
    </div>
</div>
