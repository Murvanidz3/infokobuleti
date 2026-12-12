@if ($events !== [])
<x-section id="events" :background="$alt ? 'alt' : 'white'" aria-labelledby="events-title">
    <x-section-header id="events-title" :title="__('home.events.title')" :subtitle="__('home.events.subtitle')" :href="localized_route('events.index')" :link-label="__('home.events.all')" />
    <div class="grid gap-4 md:grid-cols-3 md:gap-5">
        @foreach (array_slice($events, 0, 3) as $event)
            <x-card.event :tag="$event['tag']" :title="$event['title']" :day="$event['day']" :month="$event['month']" :when="$event['when']" :venue="$event['venue']" :price="$event['price']" :url="$event['url']" :image="$event['image']" variant="compact" />
        @endforeach
    </div>
</x-section>
@endif
