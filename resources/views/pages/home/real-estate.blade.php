@php($allUrl = localized_route('real-estate.index'))
<x-section :background="$alt ? 'alt' : 'white'" id="real-estate" aria-labelledby="real-estate-title">
    <div x-data="segmented('all')">
        <div x-data="carousel">
            <x-section-header id="real-estate-title" :title="__('home.real_estate.title')" :subtitle="__('home.real_estate.subtitle')">
                <x-slot:actions>
                    <x-link-arrow :href="$allUrl" :data-base="$allUrl" x-bind:href="value === 'all' ? $el.dataset.base : $el.dataset.base + '?deal=' + value">{{ __('home.real_estate.all') }}</x-link-arrow>
                    <x-segmented :options="__('home.real_estate.filters')" :label="__('home.real_estate.filter_label')" selected="all" />
                    <x-carousel.arrows />
                </x-slot:actions>
            </x-section-header>
            <x-carousel :label="__('home.real_estate.title')" x-ignore>
                @foreach ($properties as $property)
                    <x-carousel.item :data-segment="$property['deal']">
                        <x-card.property class="h-full" :badge="$property['badge']" :price="$property['price']" :converted="$property['converted']" :title="$property['title']" :location="$property['location']" :features="$property['features']" :url="$property['url']" :image="$property['image']" :saved="$property['saved']" :favorite="$property['favorite']" :eager="$loop->first" :promotion="$property['promotion'] ?? null" :logo="$property['logo'] ?? null" :owner-verified="$property['ownerVerified'] ?? false" />
                    </x-carousel.item>
                @endforeach
            </x-carousel>
        </div>
    </div>
</x-section>
