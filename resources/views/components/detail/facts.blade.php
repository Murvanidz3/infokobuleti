@props(['facts' => []])

{{-- Key facts: list of ['icon' => ..., 'label' => ..., 'value' => ...], read as one compact panel. --}}
<dl {{ $attributes->class(['grid grid-cols-2 gap-x-6 gap-y-4 rounded-card border border-line bg-white p-5 md:grid-cols-4']) }}>
    @foreach ($facts as $fact)
        <div class="min-w-0">
            <dt class="flex items-center gap-1.5 text-[13px] text-secondary"><x-icon :name="$fact['icon']" :size="15" class="shrink-0" />{{ $fact['label'] }}</dt>
            <dd class="mt-1 text-[15.5px] font-semibold text-navy [overflow-wrap:anywhere]">{{ $fact['value'] }}</dd>
        </div>
    @endforeach
</dl>
