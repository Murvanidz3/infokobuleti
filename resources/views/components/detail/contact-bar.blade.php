@props([
    'price',
    'converted' => null,
    // Morph alias and id of the item, as for the detail owner card: the same phone and message endpoints.
    'type',
    'id',
    'hasPhone' => true,
    'canMessage' => true,
])

{{-- Below 1100px the contact card is far down the page, so price, call and message stay on screen. --}}
<div {{ $attributes->class(['fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden']) }}>
    <div class="container-page flex h-[84px] items-center gap-3">
        <div class="min-w-0 flex-1">
            <p class="truncate text-[20px] leading-tight font-bold text-price">{{ $price }}</p>
            @if ($converted)
                <p class="truncate text-[12.5px] text-secondary">{{ $converted }}</p>
            @endif
        </div>
        @if ($canMessage)
            <div x-data="authAction(@js(auth()->check()), 'message')">
                <button type="button" x-on:click="run()" aria-label="{{ __('site.owner.write') }}"
                        class="grid size-[52px] place-items-center rounded-button border border-line-strong bg-white text-navy hover:border-navy">
                    <x-icon name="message" :size="20" />
                </button>
            </div>
        @endif
        @if ($hasPhone)
            <div x-data="phoneReveal(@js($type), {{ (int) $id }})">
                <a x-show="phone" x-cloak x-bind:href="tel"
                   class="inline-flex h-[52px] items-center gap-2 rounded-button bg-coral-pressed px-5 text-[15px] font-semibold text-white hover:bg-coral hover:text-white">
                    <x-icon name="phone" :size="18" /><span x-text="phone"></span>
                </a>
                <button type="button" x-show="!phone" x-on:click="reveal()" x-bind:disabled="busy"
                        class="inline-flex h-[52px] items-center gap-2 rounded-button bg-coral-pressed px-5 text-[15px] font-semibold text-white hover:bg-coral disabled:opacity-70">
                    <x-icon name="phone" :size="18" />{{ __('site.owner.call') }}
                </button>
            </div>
        @endif
    </div>
</div>
