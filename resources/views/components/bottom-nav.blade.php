{{-- Phones only: the four places people come back to, with "add listing" in the middle where the thumb rests. --}}
@php
    $items = [
        ['key' => 'home', 'route' => 'home', 'icon' => 'house'],
        ['key' => 'search', 'route' => 'search', 'icon' => 'search'],
        ['key' => 'add', 'route' => 'listings.create', 'icon' => 'plus'],
        ['key' => 'saved', 'route' => 'account.favorites', 'icon' => 'heart'],
        ['key' => 'profile', 'route' => 'account', 'icon' => 'user'],
    ];
@endphp

<nav aria-label="{{ __('nav.bottom.label') }}" {{ $attributes->class(['fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] md:hidden']) }}>
    <ul class="grid h-[72px] grid-cols-5 items-center px-1">
        @foreach ($items as $item)
            @php($current = request()->routeIs($item['route'], '*.'.$item['route']))
            <li class="flex justify-center">
                @if ($item['key'] === 'add')
                    <a href="{{ localized_route($item['route']) }}" aria-label="{{ __('nav.add_listing') }}"
                       class="-mt-5 grid size-14 place-items-center rounded-full bg-coral-pressed text-white shadow-cta ring-4 ring-white transition-colors duration-200 hover:bg-coral hover:text-white">
                        <x-icon name="plus" :size="24" :stroke="2.2" />
                    </a>
                @else
                    <a href="{{ localized_route($item['route']) }}" @if ($current) aria-current="page" @endif
                       class="flex min-h-11 min-w-14 flex-col items-center justify-center gap-1 rounded-field text-[11px] font-medium text-secondary aria-[current=page]:font-semibold aria-[current=page]:text-coral-pressed">
                        <x-icon :name="$item['icon']" :size="22" />
                        {{ __('nav.bottom.'.$item['key']) }}
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
