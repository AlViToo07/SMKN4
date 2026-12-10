@props([
    'caption' => null,
])

<div {{ $attributes->merge(['class' => 'bg-surface border border-n-200 rounded-[14px] shadow-[var(--shadow-card)] overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-n-200 text-[0.9375rem] leading-[1.5] text-left">
            @if ($caption)
                <caption class="sr-only">{{ $caption }}</caption>
            @endif
            {{ $slot }}
        </table>
    </div>
</div>
