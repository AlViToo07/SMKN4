@props([
    'caption' => null,
])

<div {{ $attributes->merge(['class' => 'bg-surface border border-n-200 rounded-[var(--radius-card)] shadow-[var(--shadow-card)] overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-n-200 text-[0.9375rem] leading-[1.5] text-left [&_tbody_tr]:transition-colors [&_tbody_tr]:duration-150 [&_tbody_tr:hover]:bg-brand-50/60 [&_thead]:border-b [&_thead]:border-n-200">
            @if ($caption)
                <caption class="sr-only">{{ $caption }}</caption>
            @endif
            {{ $slot }}
        </table>
    </div>
</div>
