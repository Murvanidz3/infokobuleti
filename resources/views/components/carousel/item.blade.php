@props(['size' => 'wide'])

{{-- wide: a full-width row, sized by the screen; third: larger cards, three across on wide screens. column: a row inside a narrower column, sized by
     that column (its wrapper carries @container), so two rows can sit side by side.
     min-w-0 keeps a long one-line text inside a card from stretching the slide past its share. --}}
<div {{ $attributes->class([
    'min-w-0 shrink-0 grow-0 snap-start',
    'basis-[82%] md:basis-[calc((100%-48px)/2.4)] lg:basis-[calc((100%-72px)/4)]' => $size === 'wide',
    'basis-[82%] md:basis-[calc((100%-24px)/2.2)] lg:basis-[calc((100%-48px)/3)]' => $size === 'third',
    'basis-[72%] @min-[30rem]:basis-[calc((100%-16px)/2.25)] @min-[44rem]:basis-[calc((100%-32px)/3.2)]' => $size === 'column',
]) }}>
    {{ $slot }}
</div>
