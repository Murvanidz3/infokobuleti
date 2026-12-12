@if ($events !== [])
<x-section id="events" :background="$alt ? 'alt' : 'white'" aria-labelledby="events-title">
    <div x-data="carousel">
        <x-section-header id="events-title" :title="__('home.events.title')" :subtitle="__('home.events.subtitle')" :href="localized_route('events.index')" :link-label="__('home.events.all')">
            <x-slot:actions><x-carousel.arrows /></x-slot:actions>
        </x-section-header>
        <x-carousel :label="__('home.events.title')" x-ignore>
            @foreach ($events as $event)
                <x-carousel.item size="third">
                    <x-card.event class="h-full" :tag="$event['tag']" :title="$event['title']" :day="$event['day']" :month="$event['month']" :when="$event['when']" :venue="$event['venue']" :price="$event['price']" :url="$event['url']" :image="$event['image']" />
                </x-carousel.item>
            @endforeach
        </x-carousel>
    </div>
</x-section>
@endif
