@props(['overlay' => false])

{{-- overlay: the header is see-through over the hero clip (white logo, links and buttons) until the page scrolls or the menu opens; data-over carries that state. On wider screens a light tint and blur keep the links readable over the moving picture. --}}
<header x-data="siteHeader"
        x-bind="root"
        @if ($overlay) data-overlay="true" data-over="true" @endif
        class="group/header sticky top-0 z-50 border-b border-line bg-white transition-[background-color,box-shadow,border-color] duration-300 data-[over=true]:border-transparent data-[over=true]:bg-transparent md:data-[over=true]:border-white/12 md:data-[over=true]:bg-navy/18 md:data-[over=true]:backdrop-blur-[12px] md:data-[over=true]:backdrop-saturate-[1.3] data-[scrolled=true]:bg-white/90 data-[scrolled=true]:shadow-card-soft data-[scrolled=true]:backdrop-blur-[14px] data-[scrolled=true]:backdrop-saturate-[1.6]">
    <div class="container-page flex h-16 items-center gap-7 transition-[height] duration-300 group-data-[scrolled=true]/header:h-14 md:h-[78px] md:group-data-[scrolled=true]/header:h-[62px]">
        <x-logo tone="light" class="header-logo" />

        <nav aria-label="{{ __('nav.main') }}" class="hidden flex-1 justify-center gap-4 xl:flex min-[1600px]:gap-7">
            @foreach (config('site.nav') as $key => $route)
                @php($link = nav_link($key, $route))
                <a href="{{ $link['href'] }}" @if ($link['current']) aria-current="page" @endif class="header-nav relative py-2 text-[14.5px] font-medium whitespace-nowrap text-secondary transition-colors duration-200 hover:text-navy aria-[current=page]:text-navy aria-[current=page]:after:absolute aria-[current=page]:after:inset-x-0 aria-[current=page]:after:-bottom-px aria-[current=page]:after:h-0.5 aria-[current=page]:after:rounded-full aria-[current=page]:after:bg-coral">{{ __('nav.'.$key) }}</a>
            @endforeach
        </nav>
        <div class="flex-1 xl:hidden"></div>

        <div class="flex shrink-0 items-center gap-3.5">
            <x-site-search />
            <x-language-switcher tone="light" class="header-lang max-md:hidden" />
            <x-user-menu class="max-md:hidden" />
            <x-add-listing-button collapse class="max-md:hidden" />

            <button type="button"
                    x-bind="menuButton"
                    aria-expanded="false"
                    aria-controls="mobile-drawer"
                    aria-label="{{ __('nav.menu') }}"
                    class="header-chip group/menu grid size-11 place-items-center rounded-field border border-line text-navy xl:hidden">
                <x-icon name="menu" :size="22" class="group-aria-expanded/menu:hidden" />
                <x-icon name="close" :size="22" class="hidden group-aria-expanded/menu:block" />
            </button>
        </div>
    </div>

    <div id="mobile-drawer" data-drawer class="container-page hidden flex-col gap-0.5 border-t border-line pt-3 pb-6 max-xl:group-data-[open=true]/header:flex">
        @foreach (config('site.nav') as $key => $route)
            <a href="{{ nav_link($key, $route)['href'] }}" class="border-b border-line py-3.5 text-[17px] font-medium text-navy">{{ __('nav.'.$key) }}</a>
        @endforeach
        <x-user-menu drawer />
        <div class="mt-[18px] flex flex-wrap items-center justify-between gap-3">
            <x-language-switcher size="lg" tone="light" />
            <x-add-listing-button size="lg" />
        </div>
    </div>
</header>
