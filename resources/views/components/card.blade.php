@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
    'interactive' => false,
])

<section {{ $attributes->merge(['class' => 'bg-surface border border-n-200 rounded-[var(--radius-card)] shadow-[var(--shadow-card)] overflow-hidden ' . ($interactive ? 'card-interactive' : '')]) }}>
    @if ($title || isset($headerAction))
        <header class="px-5 py-4 border-b border-n-200 flex items-start sm:items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                @if ($title)
                    <h2 class="text-[1.25rem] sm:text-[1.375rem] font-semibold text-n-900 leading-snug">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-1 text-sm text-n-600 leading-relaxed">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($headerAction)
                <div class="flex items-center gap-2.5 shrink-0">
                    {{ $headerAction }}
                </div>
            @endisset
        </header>
    @endif

    <div class="{{ $padding ? 'p-5' : '' }}">
        {{ $slot }}
    </div>
</section>
