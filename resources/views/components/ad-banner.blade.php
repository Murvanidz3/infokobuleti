@props(['placement'])

@php
    $banners = \App\Support\Banners::forSlot(\App\Enums\BannerSlot::from($placement));
@endphp

@if ($banners !== [])
    <div {{ $attributes->class('py-4') }}>
        <ul class="flex flex-col gap-3">
            @foreach ($banners as $banner)
                <li class="overflow-hidden rounded-card border border-line bg-white">
                    @if ($banner['url'])
                        <a href="{{ $banner['url'] }}" class="block">
                            <img src="{{ $banner['image'] }}" alt="{{ $banner['title'] }}" class="h-auto w-full object-cover">
                        </a>
                    @else
                        <img src="{{ $banner['image'] }}" alt="{{ $banner['title'] }}" class="h-auto w-full object-cover">
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
