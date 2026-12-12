@props([
    'image' => null,
    'video' => null,
    // Lighter square clip for phones, used before the wide one when given.
    'videoMobile' => null,
    'overlay' => 0.78,
    'categories' => [],
    'filters' => [],
])

@php
    $navy = fn (float $alpha): string => 'rgba(10,26,47,'.number_format($alpha, 3, '.', '').')';
    // Dark on the text side, clear towards the sea, so the photo still reads on wide screens.
    $gradient = "linear-gradient(90deg, {$navy($overlay)} 0%, {$navy($overlay * 0.6)} 55%, {$navy($overlay * 0.1)} 100%)";
    // On phones the clip shows through the middle; the top keeps enough shade for the white title.
    $phoneGradient = "linear-gradient(to bottom, {$navy($overlay * 0.7)} 0%, {$navy($overlay * 0.25)} 55%, {$navy($overlay * 0.55)} 100%)";
@endphp

{{-- On phones the hero fills the first screen down to the bottom navigation and runs under the see-through header. --}}
<section {{ $attributes->class(['relative flex bg-navy max-md:-mt-16 max-md:min-h-[calc(100svh-var(--bottom-bar,0px))] md:min-h-[460px] md:items-center']) }}>
    @if ($image || $video)
        <div class="absolute inset-0 overflow-hidden">
            <x-image :src="$image" alt="" loading="eager" fetchpriority="high" />
            @if ($video)
                {{-- Fully visible from the start: Safari does not autoplay a clip it treats as hidden. The poster is the same photo, so nothing blank shows before the first frame. --}}
                <video x-data="heroVideo" autoplay muted loop playsinline webkit-playsinline preload="auto" aria-hidden="true" tabindex="-1" disablepictureinpicture disableremoteplayback
                       @if ($image) poster="{{ $image }}" @endif
                       class="absolute inset-0 size-full scale-[1.04] object-cover motion-reduce:hidden">
                    @if ($videoMobile)
                        <source src="{{ $videoMobile }}" type="video/mp4" media="(max-width: 767px)">
                    @endif
                    <source src="{{ $video }}" type="video/mp4">
                </video>
            @endif
        </div>
    @endif
    <div class="pointer-events-none absolute inset-0 md:hidden" style="background: {{ $phoneGradient }}"></div>
    <div class="pointer-events-none absolute inset-0 max-md:hidden" style="background: {{ $gradient }}"></div>

    <div class="container-page relative flex flex-col py-[clamp(28px,5vw,64px)] w-full max-md:flex-1 max-md:pt-[92px]">
        <p class="mb-3.5 inline-flex items-center gap-2 text-sm font-medium text-white/88 max-md:hidden">
            <x-icon name="pin" :size="16" />
            {{ __('home.hero.location') }}
        </p>
        <h1 class="max-w-[680px] font-serif max-md:[text-shadow:0_1px_14px_rgba(10,26,47,0.55)] text-[clamp(30px,3.6vw,46px)] leading-[1.22] font-semibold text-balance text-white">{{ __('home.hero.title') }}</h1>
        <p class="mt-3.5 max-w-[560px] max-md:hidden text-[clamp(15px,1.2vw,17px)] leading-[1.6] text-pretty text-white/86">{{ __('home.hero.subtitle') }}</p>

        {{-- On phones the panel sits low, near the thumb, and the clip shows through the middle. --}}
        <x-hero.search-panel :categories="$categories" :filters="$filters" class="mt-5 max-w-[920px] max-md:mt-auto md:mt-8" />
    </div>
</section>

@if ($categories !== [])
    {{-- Not on phones: there the hero's own tiles lead to the same sections. --}}
    <section aria-labelledby="categories-title" class="container-page pt-8 max-md:hidden">
        <h2 id="categories-title" class="sr-only">{{ __('home.categories.title') }}</h2>
        <ul data-hero-categories class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
            @foreach ($categories as $category)
                <li class="min-w-0">
                    <x-category-tile variant="card" :tone="$category['key'] ?? null" :name="$category['name']" :count="$category['count']" :icon="$category['icon']" :url="$category['url']" />
                </li>
            @endforeach
        </ul>
    </section>
@endif
