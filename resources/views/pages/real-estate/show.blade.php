<x-layout.app :title="$property->title" :description="$description" :seo="$seo" :noindex="$preview" bottom-bar="contact">
    @if ($preview)
        <x-detail.preview-banner :status="$property->status->getLabel()" />
    @endif

    <div class="container-page pt-5 pb-[clamp(56px,6vw,96px)]">
        <x-breadcrumbs :items="$breadcrumbs" />

        <div class="mt-4 mb-5 flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    @unless ($property->isVacation())
                        <x-badge variant="navy">{{ $property->deal->getLabel() }}</x-badge>
                    @endunless
                    <x-badge variant="tint">{{ $property->categoryLabel() }}</x-badge>
                    @if ($property->listed_by)
                        <x-badge variant="outline">{{ $property->listed_by->getLabel() }}</x-badge>
                    @endif
                </div>
                <h1 class="font-serif text-[clamp(26px,2.8vw,38px)] leading-[1.22] font-semibold text-balance text-navy">{{ $property->title }}</h1>
                <p class="mt-2 flex items-center gap-1.5 text-[14.5px] text-secondary"><x-icon name="pin" :size="16" class="text-navy" />{{ $card['location'] }}</p>
            </div>
            <x-detail.actions type="property" :id="$property->id" :title="$property->title" :saved="$saved" :owner-id="$property->user_id" />
        </div>

        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_380px]">
            <div class="flex min-w-0 flex-col gap-10">
                <x-detail.gallery :images="$gallery" :title="$property->title" fit="column" />

                <x-detail.facts :facts="$facts" />

                @if (filled($property->description))
                    <x-detail.section :title="__('site.detail.description')">
                        <x-detail.text :text="$property->description" />
                    </x-detail.section>
                @endif

                @if ($property->features->isNotEmpty())
                    <x-detail.section :title="__('site.real_estate.features')">
                        <ul class="grid grid-cols-2 gap-x-6 gap-y-3 xs:grid-cols-3">
                            @foreach ($property->features->unique('slug') as $feature)
                                <li class="flex items-center gap-2.5 text-[15px] text-navy"><x-icon :name="\App\View\Components\Icon::has($feature->icon) ? $feature->icon : 'check'" :size="18" class="shrink-0 text-sea" />{{ $feature->name }}</li>
                            @endforeach
                        </ul>
                    </x-detail.section>
                @endif

                @if ($property->lat !== null)
                    <x-detail.section :title="__('site.detail.location')">
                        <x-detail.map :lat="$property->lat" :lng="$property->lng" :title="$property->title" :nearby="$nearby" :address="$card['location']" />
                    </x-detail.section>
                @endif
            </div>

            <aside class="flex flex-col gap-5 lg:sticky lg:top-24 lg:self-start">
                <x-detail.owner :owner="$owner" type="property" :id="$property->id" :has-phone="$hasPhone" :title="$property->title">
                    <x-slot:header>
                        <p class="text-[30px] leading-tight font-bold text-price">{{ $card['price'] }}</p>
                        @if ($card['converted'])
                            <p class="mt-1 text-[14px] text-secondary">{{ $card['converted'] }}</p>
                        @endif
                    </x-slot:header>
                    @if ($property->published_at)
                        <p class="mt-4 text-[13px] text-secondary">{{ __('site.detail.published', ['date' => $property->published_at->format('d.m.Y')]) }} · {{ __('site.detail.views', ['count' => $property->views_count]) }}</p>
                    @endif
                </x-detail.owner>
                <x-insights.price :insight="$insight" />
                <x-ad-banner placement="listing_sidebar" />
                <p class="flex gap-2.5 rounded-tile bg-surface-alt p-4 text-[13px] leading-[1.55] text-secondary"><x-icon name="shield" :size="18" class="shrink-0 text-navy" />{{ __('site.detail.safety') }}</p>
            </aside>
        </div>

        @if ($similar->isNotEmpty())
            <x-detail.section :title="__('site.detail.similar')" class="mt-14 border-t pt-10">
                <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,270px),1fr))] gap-5">
                    @foreach ($similar as $item)
                        <x-card.property :badge="$item['badge']" :price="$item['price']" :converted="$item['converted']" :title="$item['title']" :location="$item['location']" :features="$item['features']" :url="$item['url']" :image="$item['image']" :saved="$item['saved']" :favorite="$item['favorite']" />
                    @endforeach
                </div>
            </x-detail.section>
        @endif
    </div>

    <x-detail.contact-bar :price="$card['price']" :converted="$card['converted']" type="property" :id="$property->id" :has-phone="$hasPhone" />
</x-layout.app>
