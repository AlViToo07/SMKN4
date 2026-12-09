@props([
    'title',
    'subtitle' => null,
    'backHref' => null,
    'backLabel' => 'Kembali',
])

<div {{ $attributes->merge(['class' => 'flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6']) }}>
    <div class="space-y-1 min-w-0">
        @if ($backHref)
            <a href="{{ $backHref }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline min-h-8">
                <x-icon name="chev-left" class="size-3.5" />
                <span>{{ $backLabel }}</span>
            </a>
        @endif

        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-xl sm:text-2xl font-bold text-n-900 tracking-tight">{{ $title }}</h1>
            @isset($badge)
                {{ $badge }}
            @endisset
        </div>

        @if ($subtitle)
            <p class="text-sm text-n-500 leading-relaxed">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            {{ $actions }}
        </div>
    @endisset
</div>
