@props([
    'items' => [],
    'active' => null,
])

<nav aria-label="Navigasi tab" {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1.5 rounded-[12px] bg-n-100 p-1']) }}>
    @foreach ($items as $item)
        @php
            $isActive = $active !== null
                ? (string) $active === (string) ($item['key'] ?? '')
                : (bool) ($item['active'] ?? false);
        @endphp
        <a href="{{ $item['href'] }}"
            @if($isActive) aria-current="page" @endif
            class="min-h-10 inline-flex items-center gap-1.5 rounded-[9px] px-3.5 py-2 text-xs font-semibold transition-colors {{ $isActive ? 'bg-surface text-brand-800 shadow-xs' : 'text-n-600 hover:text-n-900 hover:bg-surface/60' }}">
            <span>{{ $item['label'] }}</span>
            @if (isset($item['count']))
                <span class="rounded-full px-1.5 py-0.5 text-[11px] num-tabular {{ $isActive ? 'bg-brand-100 text-brand-800' : 'bg-n-200 text-n-700' }}">
                    {{ $item['count'] }}
                </span>
            @endif
        </a>
    @endforeach
</nav>
