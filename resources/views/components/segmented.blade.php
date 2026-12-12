@props([
    'options',
    'label',
    'selected' => null,
])

{{-- Buttons bind to `option` on the closest x-data="segmented(...)" scope, which sets `value`. --}}
<div role="group" aria-label="{{ $label }}" {{ $attributes->class(['flex gap-1 rounded-full border border-line bg-surface-alt p-1 max-md:grid max-md:w-full max-md:min-w-0 max-md:auto-cols-fr max-md:grid-flow-col max-md:gap-0.5']) }}>
    {{-- On phones the options share the full width in equal parts, so the row never runs past the screen. --}}
    @foreach ($options as $value => $text)
        <button type="button"
                data-value="{{ $value }}"
                x-bind="option"
                aria-pressed="{{ $value === $selected ? 'true' : 'false' }}"
                class="hit-44 relative min-w-0 rounded-full bg-transparent px-[18px] py-[9px] text-sm font-semibold max-md:px-1 max-md:text-[12.5px] max-md:whitespace-nowrap text-secondary transition-colors duration-250 aria-pressed:bg-navy aria-pressed:text-white">{{ $text }}</button>
    @endforeach
</div>
