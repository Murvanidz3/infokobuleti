@props([
    // The homepage sections in their order: key, name and url, as HomepageData::categories() gives them.
    'categories' => [],
    // Choices per section, as HomepageData::searchFilters() gives them.
    'filters' => [],
])

@php
    $choice = fn (string $name, string $label, string $any, array $options): array => ['name' => $name, 'label' => $label, 'any' => $any, 'options' => $options];
    $any = __('home.search.any');

    // Each section: the list page the form opens, a fixed rubric, and its own choices.
    $targets = [
        'vacation' => [
            'action' => localized_route('real-estate.index'),
            'rubric' => 'vacation',
            'fields' => [$choice('type[0]', __('home.search.fields.stay_type'), $any, $filters['vacationTypes'] ?? [])],
        ],
        'real_estate' => [
            'action' => localized_route('real-estate.index'),
            'rubric' => null,
            'fields' => [
                $choice('deal', __('home.search.fields.deal'), $any, $filters['deals'] ?? []),
                $choice('type[0]', __('home.search.fields.property_type'), $any, $filters['propertyTypes'] ?? []),
            ],
        ],
        'market' => [
            'action' => localized_route('classifieds.index'),
            'rubric' => null,
            'fields' => [$choice('category', __('home.search.fields.category'), __('site.filters.all_categories'), $filters['marketCategories'] ?? [])],
        ],
        'jobs' => [
            'action' => localized_route('jobs.index'),
            'rubric' => null,
            'fields' => [$choice('category', __('home.search.fields.category'), __('site.filters.all_categories'), $filters['jobCategories'] ?? [])],
        ],
    ];
    $scopes = array_values(array_filter($categories, fn (array $category): bool => isset($targets[$category['key'] ?? ''])));
    $first = $scopes[0]['key'] ?? 'real_estate';
    $client = array_map(fn (array $target): array => ['action' => $target['action'], 'rubric' => $target['rubric']], $targets);
@endphp

{{-- One search for the four sections: the choice above the fields picks the list page the form opens and the filters shown for it. Empty choices are left out of the address. --}}
<div x-data="{ scope: @js($first), targets: @js($client) }" {{ $attributes->class(['rounded-panel bg-white p-2 text-navy shadow-overlay']) }}>
    <fieldset class="flex min-w-0 gap-1 overflow-x-auto border-b border-line px-2 pt-1 scrollbar-none">
        <legend class="sr-only">{{ __('home.search.scope') }}</legend>
        @foreach ($scopes as $scope)
            <label class="relative shrink-0 cursor-pointer">
                <input type="radio" name="hero-scope" value="{{ $scope['key'] }}" x-model="scope" autocomplete="off" @checked($loop->first) class="peer sr-only">
                <span class="flex h-11 items-center px-3.5 text-sm font-medium whitespace-nowrap text-secondary transition-colors peer-checked:font-bold peer-checked:text-navy peer-checked:shadow-[inset_0_-3px_0_var(--color-coral)] peer-focus-visible:outline-2 peer-focus-visible:outline-coral hover:text-navy">{{ $scope['name'] }}</span>
            </label>
        @endforeach
    </fieldset>

    <form action="{{ $targets[$first]['action'] }}" x-bind:action="targets[scope].action" method="get" role="search" aria-label="{{ __('home.search.label') }}"
          x-on:submit.prevent="const params = new URLSearchParams(); new FormData($el).forEach((value, key) => { if (value !== '') params.append(key, value) }); window.location.href = $el.action + (params.size ? '?' + params : '')"
          class="flex flex-wrap gap-2 px-1 pt-2.5 pb-1">
        <input type="hidden" name="rubric" value="vacation" @disabled($first !== 'vacation') x-bind:disabled="targets[scope].rubric === null">

        <label class="flex min-w-[200px] flex-[2_1_240px] flex-col gap-0.5 rounded-button bg-surface-alt px-3.5 py-1.5 focus-within:ring-2 focus-within:ring-coral">
            <span class="text-xs font-semibold text-secondary">{{ __('home.search.fields.query') }}</span>
            <input type="text" name="q" placeholder="{{ __('home.search.placeholders.anything') }}"
                   class="h-7 min-w-0 bg-transparent text-[15px] text-navy outline-none placeholder:text-secondary/80">
        </label>

        @foreach ($targets as $key => $target)
            @foreach ($target['fields'] as $field)
                @continue($field['options'] === [])
                <label data-hero-filter="{{ $key }}" x-show="scope === @js($key)" @if ($key !== $first) style="display: none" @endif
                       class="flex min-w-[150px] flex-[1_1_160px] flex-col gap-0.5 rounded-button bg-surface-alt px-3.5 py-1.5 focus-within:ring-2 focus-within:ring-coral">
                    <span class="text-xs font-semibold text-secondary">{{ $field['label'] }}</span>
                    <select name="{{ $field['name'] }}" autocomplete="off" @disabled($key !== $first) x-bind:disabled="scope !== @js($key)"
                            class="h-7 min-w-0 cursor-pointer bg-transparent text-[15px] text-navy outline-none">
                        <option value="">{{ $field['any'] }}</option>
                        @foreach ($field['options'] as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        @endforeach

        <button type="submit" class="inline-flex min-h-14 flex-[0_0_auto] items-center justify-center gap-2 rounded-button bg-coral-pressed px-6 text-[15px] font-semibold text-white transition-colors duration-200 hover:bg-coral max-xs:w-full">
            <x-icon name="search" :size="18" :stroke="2.2" />{{ __('home.search.submit') }}
        </button>
    </form>
</div>
