{{-- Two columns, each a row that slides sideways like the real estate cards. --}}
<x-section :background="$alt ? 'alt' : 'white'" id="classifieds">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,460px),1fr))] gap-x-8 gap-y-[clamp(40px,3vw,48px)]">
        <div aria-labelledby="classifieds-title" role="region" x-data="carousel" class="@container min-w-0">
            <x-section-header size="sm" id="classifieds-title" :title="__('home.classifieds.title')" :href="localized_route('classifieds.index')">
                <x-slot:actions><x-carousel.arrows /></x-slot:actions>
            </x-section-header>
            @if (($marketRoots ?? []) !== [])
                <h3 id="market-categories-title" class="sr-only">{{ __('home.market.categories_title') }}</h3>
                <ul aria-labelledby="market-categories-title" class="-mt-1 mb-4 flex gap-2 max-md:-mx-[clamp(20px,4.5vw,64px)] max-md:overflow-x-auto max-md:px-[clamp(20px,4.5vw,64px)] max-md:scrollbar-none md:flex-wrap">
                    @foreach (array_slice($marketRoots, 0, 5) as $root)
                        <li class="shrink-0">
                            <a href="{{ $root['url'] }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-full bg-surface-alt px-3.5 text-[13px] whitespace-nowrap text-navy transition-colors hover:bg-coral-tint hover:text-navy">
                                {{ $root['name'] }} <span class="text-secondary">· {{ $root['total'] }}</span>
                            </a>
                        </li>
                    @endforeach
                    <li class="shrink-0">
                        <a href="{{ localized_route('classifieds.index') }}" class="inline-flex min-h-9 items-center rounded-full border border-line px-3.5 text-[13px] font-semibold whitespace-nowrap text-navy transition-colors hover:border-navy hover:text-navy">{{ __('home.market.all_categories') }}</a>
                    </li>
                </ul>
            @endif
            <x-carousel :label="__('home.classifieds.title')" gap="sm" x-ignore>
                @foreach ($classifieds as $classified)
                    <x-carousel.item size="column">
                        <x-card.classified-tile class="h-full" :title="$classified['title']" :meta="$classified['meta']" :price="$classified['price']" :time="$classified['time']" :icon="$classified['icon']" :is-new="$classified['isNew']" :url="$classified['url']" :image="$classified['image'] ?? null" :saved="$classified['saved'] ?? false" :favorite="$classified['favorite'] ?? null" :promotion="$classified['promotion'] ?? null" />
                    </x-carousel.item>
                @endforeach
            </x-carousel>
        </div>
        <div id="jobs" aria-labelledby="jobs-title" role="region" x-data="carousel" class="@container min-w-0">
            <x-section-header size="sm" id="jobs-title" :title="__('home.jobs.title')" :href="localized_route('jobs.index')">
                <x-slot:actions><x-carousel.arrows /></x-slot:actions>
            </x-section-header>
            <x-carousel :label="__('home.jobs.title')" gap="sm" x-ignore>
                @foreach ($jobs as $job)
                    <x-carousel.item size="column">
                        <x-card.job-tile :title="$job['title']" :employer="$job['employer']" :salary="$job['salary']" :period="$job['period']" :kind="$job['kind'] ?? null" :type="$job['type']" :seasonal="$job['seasonal']" :posted="$job['posted']" :url="$job['url']" :promotion="$job['promotion'] ?? null" :logo="$job['logo'] ?? null" />
                    </x-carousel.item>
                @endforeach
            </x-carousel>
        </div>
    </div>
</x-section>
