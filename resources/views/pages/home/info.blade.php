<x-section :background="$alt ? 'alt' : 'white'" spacing="tight" class="border-y border-line" aria-labelledby="info-title">
    <div class="mb-5 flex flex-wrap items-baseline justify-between gap-4">
        <h2 id="info-title" class="font-serif text-[clamp(24px,2vw,30px)] leading-[1.25] font-semibold text-navy">{{ __('home.info.title') }}</h2>
        @if ($info['updated'])
            <span class="text-[13.5px] text-secondary">{{ $info['updated'] }}</span>
        @endif
    </div>
    {{-- Phones: weather and rates full width, the airport and the station side by side. --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-[repeat(auto-fit,minmax(min(100%,250px),1fr))] md:gap-4">
        <x-info-widget icon="sun" tone="sun" class="max-md:col-span-2" :label="__('home.info.weather')">
            <x-info-widget.stat size="display" :value="$info['weather']['air'] ?? '—'" :caption="$info['weather']['condition'] ?? __('site.weather.unavailable')" />
        </x-info-widget>
        <x-info-widget icon="exchange" tone="mint" class="max-md:col-span-2" :label="__('home.info.rates')">
            <dl class="grid grid-cols-3 gap-2">
                @foreach ($info['rates'] as $currency => $rate)
                    <div class="rounded-button bg-white/70 px-2.5 py-2">
                        <dt class="text-[11.5px] font-semibold tracking-wide text-tab-realestate">{{ $currency }}</dt>
                        <dd class="mt-1 text-[18px] font-semibold text-navy">{{ $rate }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-info-widget>
        <x-info-widget icon="plane" tone="sea" :label="__('home.info.airport')">
            <x-info-widget.stat :value="$info['airport']['distance']" :caption="$info['airport']['note']" />
        </x-info-widget>
        <x-info-widget icon="train" tone="violet" :label="__('home.info.railway')">
            <x-info-widget.stat :value="$info['railway']['value']" :caption="$info['railway']['note']" />
        </x-info-widget>
    </div>
</x-section>
