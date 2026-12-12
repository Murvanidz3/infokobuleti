@props([
    // The homepage sections in their order: key, name and url, as HomepageData::categories() gives them.
    'categories' => [],
    // District filter options: slug => name.
    'locations' => [],
])

@php
    $targets = [
        'vacation' => ['action' => localized_route('real-estate.index'), 'rubric' => 'vacation', 'price' => true],
        'real_estate' => ['action' => localized_route('real-estate.index'), 'rubric' => null, 'price' => true],
        'market' => ['action' => localized_route('classifieds.index'), 'rubric' => null, 'price' => true],
        'jobs' => ['action' => localized_route('jobs.index'), 'rubric' => null, 'price' => false],
    ];
    $scopes = array_values(array_filter($categories, fn (array $category): bool => isset($targets[$category['key'] ?? ''])));
    $first = $scopes[0]['key'] ?? 'real_estate';
@endphp

{{-- One search for the four sections: the choice above the fields picks the list page the form opens, with its own filters. --}}
<div x-data="{ scope: @js($first), targets: @js($targets) }" {{ $attributes->class(['rounded-panel bg-white p-2 text-navy shadow-overlay']) }}>
    <fieldset class="flex gap-1 overflow-x-auto border-b border-line px-2 pt-1">
        <legend class="sr-only">{{ __('home.search.scope') }}</legend>
        @foreach ($scopes as $scope)
            <label class="relative shrink-0 cursor-pointer">
                <input type="radio" name="hero-scope" value="{{ $scope['key'] }}" x-model="scope" @checked($loop->first) class="peer sr-only">
                <span class="flex h-11 items-center px-3.5 text-sm font-medium whitespace-nowrap text-secondary transition-colors peer-checked:font-bold peer-checked:text-navy peer-checked:shadow-[inset_0_-3px_0_var(--color-coral)] peer-focus-visible:outline-2 peer-focus-visible:outline-coral hover:text-navy">{{ $scope['name'] }}</span>
            </label>
        @endforeach
    </fieldset>

    <form action="{{ $targets[$first]['action'] }}" x-bind:action="targets[scope].action" method="get" role="search" aria-label="{{ __('home.search.label') }}"
          class="flex flex-wrap gap-2 px-1 pt-2.5 pb-1">
        <input type="hidden" name="rubric" value="vacation" @disabled($first !== 'vacation') x-bind:disabled="targets[scope].rubric === null">

        <label class="flex min-w-[220px] flex-[2_1_260px] flex-col gap-0.5 rounded-button bg-surface-alt px-3.5 py-1.5 focus-within:ring-2 focus-within:ring-coral">
            <span class="text-xs font-semibold text-secondary">{{ __('home.search.fields.query') }}</span>
            <input type="text" name="q" placeholder="{{ __('home.search.placeholders.anything') }}"
                   class="h-7 min-w-0 bg-transparent text-[15px] text-navy outline-none placeholder:text-secondary/80">
        </label>

        @if ($locations !== [])
            <label class="flex min-w-[150px] flex-[1_1_160px] max-md:hidden flex-col gap-0.5 rounded-button bg-surface-alt px-3.5 py-1.5 focus-within:ring-2 focus-within:ring-coral">
                <span class="text-xs font-semibold text-secondary">{{ __('home.search.fields.location') }}</span>
                <select name="location" class="h-7 min-w-0 cursor-pointer bg-transparent text-[15px] text-navy outline-none">
                    <option value="">{{ __('site.filters.all_locations') }}</option>
                    @foreach ($locations as $slug => $name)
                        <option value="{{ $slug }}">{{ $name }}</option>
                    @endforeach
                </select>
            </label>
        @endif

        <label x-show="targets[scope].price" class="flex min-w-[130px] max-md:hidden flex-[1_1_150px] flex-col gap-0.5 rounded-button bg-surface-alt px-3.5 py-1.5 focus-within:ring-2 focus-within:ring-coral">
            <span class="text-xs font-semibold text-secondary">{{ __('site.filters.price_up_to') }}, ₾</span>
            <input type="number" name="price_max" min="0" step="1" inputmode="numeric" placeholder="₾" x-bind:disabled="! targets[scope].price"
                   class="h-7 min-w-0 bg-transparent text-[15px] text-navy outline-none placeholder:text-secondary/80">
        </label>

        <button type="submit" class="inline-flex min-h-14 flex-[0_0_auto] items-center justify-center gap-2 rounded-button bg-coral-pressed px-6 text-[15px] font-semibold text-white transition-colors duration-200 hover:bg-coral max-xs:w-full">
            <x-icon name="search" :size="18" :stroke="2.2" />{{ __('home.search.submit') }}
        </button>
    </form>
</div>
