@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

<section {{ $attributes->merge(['class' => 'bg-surface border border-n-200 rounded-[14px] shadow-[var(--shadow-card)] overflow-hidden']) }}>
    @if ($title || isset($headerAction))
        <header class="px-5 py-4 border-b border-n-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                @if ($title)
                    <h2 class="text-base font-semibold text-n-900">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-n-500">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($headerAction)
                <div class="flex items-center gap-2">
                    {{ $headerAction }}
                </div>
            @endisset
        </header>
    @endif

    <div class="{{ $padding ? 'p-5' : '' }}">
        {{ $slot }}
    </div>
</section>
