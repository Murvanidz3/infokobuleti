{{-- On phones the places slide sideways like the other home rows; wider screens keep the grid. --}}
<x-section :background="$alt ? 'alt' : 'white'" id="guide" aria-labelledby="guide-title">
    <x-section-header id="guide-title" :title="__('home.guide.title')" :subtitle="__('home.guide.subtitle')" :href="localized_route('guide.index')" :link-label="__('home.guide.all')" />
    <div data-guide-track class="grid grid-cols-1 gap-5 scrollbar-none max-md:-m-1.5 max-md:flex max-md:snap-x max-md:snap-mandatory max-md:scroll-px-1.5 max-md:gap-4 max-md:overflow-x-auto max-md:p-1.5 max-md:pb-4 md:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr]">
        @foreach ($guide as $place)
            <x-card.guide
                :feature="$loop->first"
                :class="'max-md:min-h-[400px] max-md:shrink-0 max-md:basis-[82%] max-md:snap-start '.($loop->first
                    ? 'md:col-span-2 md:min-h-[440px] lg:col-span-1 lg:row-span-2 lg:min-h-[580px]'
                    : 'md:min-h-[260px] lg:min-h-[280px]')"
                :tag="$place['tag']" :title="$place['title']" :description="$place['description']" :meta="$place['meta']" :url="$place['url']" :image="$place['image']" />
        @endforeach
    </div>
</x-section>
