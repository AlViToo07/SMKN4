@props([
    'label',
    'value',
    'meta' => null,
    'icon' => null,
    'tone' => 'brand',
])

@php
    $iconTones = [
        'brand' => 'bg-brand-50 text-brand-700 border border-brand-200',
        'ok' => 'bg-ok-50 text-ok-700 border border-ok-700/20',
        'warn' => 'bg-warn-50 text-warn-700 border border-warn-600/25',
        'danger' => 'bg-danger-50 text-danger-600 border border-danger-600/20',
        'info' => 'bg-info-50 text-info-700 border border-info-700/20',
        'neutral' => 'bg-n-50 text-n-700 border border-n-200',
    ];
    $iconClass = $iconTones[$tone] ?? $iconTones['brand'];
@endphp

<div {{ $attributes->merge(['class' => 'ui-fade-in card-interactive bg-surface border border-n-200 rounded-[var(--radius-card)] p-5 shadow-[var(--shadow-card)] flex flex-col justify-between gap-3']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="font-display text-[2rem] sm:text-[2.25rem] font-bold text-brand-800 num-tabular leading-none tracking-tight">{{ $value }}</div>
        @if ($icon)
            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-[10px] {{ $iconClass }}">
                <x-icon :name="$icon" class="size-5" />
            </span>
        @endif
    </div>
    <div>
        <div class="text-[0.9375rem] font-semibold text-n-800 leading-snug">{{ $label }}</div>
        @if ($meta)
            <p class="mt-1 text-sm text-n-600 leading-relaxed">{{ $meta }}</p>
        @endif
    </div>
</div>
