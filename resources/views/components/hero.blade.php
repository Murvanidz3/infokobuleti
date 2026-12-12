@props([
    'image' => null,
    'video' => null,
    'overlay' => 0.78,
    'categories' => [],
    'locations' => [],
])

@php
    $navy = fn (float $alpha): string => 'rgba(10,26,47,'.number_format($alpha, 3, '.', '').')';
    // Dark on the text side, clear towards the sea, so the photo still reads on wide screens.
    $gradient = "linear-gradient(90deg, {$navy($overlay)} 0%, {$navy($overlay * 0.6)} 55%, {$navy($overlay * 0.1)} 100%)";
    $phoneGradient = "linear-gradient(to top, {$navy($overlay)} 0%, {$navy($overlay * 0.6)} 100%)";
@endphp

<section {{ $attributes->class(['relative flex items-center bg-navy md:min-h-[460px]']) }}>
    @if ($image || $video)
        <div class="absolute inset-0 overflow-hidden">
            <x-image :src="$image" alt="" loading="eager" fetchpriority="high" />
            @if ($video)
                <video autoplay muted loop playsinline preload="auto" aria-hidden="true" tabindex="-1" disablepictureinpicture
                       class="absolute inset-0 size-full scale-[1.04] object-cover motion-reduce:hidden">
                    <source src="{{ $video }}" type="video/mp4" media="(prefers-reduced-motion: no-preference)">
                </video>
            @endif
        </div>
    @endif
    <div class="pointer-events-none absolute inset-0 md:hidden" style="background: {{ $phoneGradient }}"></div>
    <div class="pointer-events-none absolute inset-0 max-md:hidden" style="background: {{ $gradient }}"></div>

    <div class="container-page relative py-[clamp(36px,5vw,64px)]">
        <p class="mb-3.5 inline-flex items-center gap-2 text-sm font-medium text-white/88 max-md:hidden">
            <x-icon name="pin" :size="16" />
            {{ __('home.hero.location') }}
        </p>
        <h1 class="max-w-[680px] font-serif text-[clamp(30px,3.6vw,46px)] leading-[1.22] font-semibold text-balance text-white">{{ __('home.hero.title') }}</h1>
        <p class="mt-3.5 max-w-[560px] max-md:hidden text-[clamp(15px,1.2vw,17px)] leading-[1.6] text-pretty text-white/86">{{ __('home.hero.subtitle') }}</p>

        <x-hero.search-panel :categories="$categories" :locations="$locations" class="mt-5 max-w-[920px] md:mt-8" />
    </div>
</section>

@if ($categories !== [])
    <section aria-labelledby="categories-title" class="container-page pt-8">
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
