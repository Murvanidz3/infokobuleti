<x-layout.app :seo="['page' => 'home', 'schema' => $schema]" header-overlay>
    <x-hero :image="$heroImage" :video="$heroVideo" :video-mobile="$heroVideoMobile ?? null" :categories="$categories" :filters="$searchFilters ?? []" />

    <x-ad-banner placement="home_top" class="container-page" />

    @foreach ($sections as $section)
        @include('pages.home.'.$section, ['alt' => $loop->odd])
        @if ($loop->iteration === 2)
            <x-ad-banner placement="home_middle" class="container-page" />
        @endif
    @endforeach

    <x-cta-banner id="post" :href="localized_route('listings.create')" :title="__('home.cta.title')" :text="__('home.cta.text')" :action="__('home.cta.button')" />
</x-layout.app>
