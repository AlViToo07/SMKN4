@props([
    'items' => [],
    'active' => null,
])

<nav aria-label="Navigasi tab" {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1.5 rounded-[var(--radius-card)] border border-n-200 bg-n-50 p-1.5']) }}>
    @foreach ($items as $item)
        @php
            $isActive = $active !== null
                ? (string) $active === (string) ($item['key'] ?? '')
                : (bool) ($item['active'] ?? false);
        @endphp
        <a href="{{ $item['href'] }}"
            @if($isActive) aria-current="page" @endif
            class="min-h-11 inline-flex items-center gap-2 rounded-[9px] px-4 py-2 text-sm font-semibold transition-colors duration-150 {{ $isActive ? 'bg-surface text-brand-800 shadow-[var(--shadow-card)]' : 'text-n-700 hover:text-n-900 hover:bg-surface/70' }}">
            <span>{{ $item['label'] }}</span>
            @if (isset($item['count']))
                <span class="rounded-full px-2 py-0.5 text-sm num-tabular {{ $isActive ? 'bg-brand-100 text-brand-900' : 'bg-n-200 text-n-800' }}">
                    {{ $item['count'] }}
                </span>
            @endif
        </a>
    @endforeach
</nav>
