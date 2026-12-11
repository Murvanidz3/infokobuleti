<x-section :background="$alt ? 'alt' : 'white'" id="classifieds">
    @if (($marketRoots ?? []) !== [])
        <x-section-header size="sm" id="market-categories-title" :title="__('home.market.categories_title')" :href="localized_route('classifieds.index')" :link-label="__('home.market.all_categories')" />
        <ul aria-labelledby="market-categories-title" class="mb-[clamp(32px,3vw,48px)] grid grid-cols-2 gap-3 xs:grid-cols-4">
            @foreach (array_slice($marketRoots, 0, 8) as $root)
                <li class="min-w-0">
                    <x-category-tile :name="$root['name']" :count="$root['count']" :icon="$root['icon']" :url="$root['url']" />
                </li>
            @endforeach
        </ul>
    @endif
    <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,460px),1fr))] gap-x-8 gap-y-[clamp(40px,3vw,48px)]">
        <div aria-labelledby="classifieds-title" role="region">
            <x-section-header size="sm" id="classifieds-title" :title="__('home.classifieds.title')" :href="localized_route('classifieds.index')" />
            <x-list-panel>
                @foreach ($classifieds as $classified)
                    <x-card.classified :title="$classified['title']" :meta="$classified['meta']" :price="$classified['price']" :time="$classified['time']" :icon="$classified['icon']" :is-new="$classified['isNew']" :url="$classified['url']" :promotion="$classified['promotion'] ?? null" />
                @endforeach
            </x-list-panel>
        </div>
        <div id="jobs" aria-labelledby="jobs-title" role="region">
            <x-section-header size="sm" id="jobs-title" :title="__('home.jobs.title')" :href="localized_route('jobs.index')" />
            <x-list-panel>
                @foreach ($jobs as $job)
                    <x-card.job :title="$job['title']" :employer="$job['employer']" :salary="$job['salary']" :period="$job['period']" :kind="$job['kind'] ?? null" :type="$job['type']" :seasonal="$job['seasonal']" :posted="$job['posted']" :url="$job['url']" :promotion="$job['promotion'] ?? null" :logo="$job['logo'] ?? null" />
                @endforeach
            </x-list-panel>
        </div>
    </div>
</x-section>
