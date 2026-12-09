@props([
    'label',
    'value',
    'meta' => null,
    'icon' => null,
    'tone' => 'brand',
])

@php
    $iconTones = [
        'brand' => 'bg-brand-50 text-brand-700 border border-brand-100',
        'ok' => 'bg-ok-50 text-ok-700 border border-ok-100',
        'warn' => 'bg-warn-50 text-warn-700 border border-warn-100',
        'danger' => 'bg-danger-50 text-danger-700 border border-danger-100',
        'info' => 'bg-info-50 text-info-700 border border-info-100',
        'neutral' => 'bg-n-50 text-n-700 border border-n-200',
    ];
    $iconClass = $iconTones[$tone] ?? $iconTones['brand'];
@endphp

<div {{ $attributes->merge(['class' => 'bg-surface border border-n-200 rounded-[14px] p-4 sm:p-5 shadow-[var(--shadow-card)] flex flex-col justify-between gap-3']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="text-xs font-semibold uppercase tracking-wide text-n-600">{{ $label }}</div>
        @if ($icon)
            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[10px] {{ $iconClass }}">
                <x-icon :name="$icon" class="size-4.5" />
            </span>
        @endif
    </div>
    <div>
        <div class="text-2xl sm:text-3xl font-bold text-n-900 num-tabular tracking-tight">{{ $value }}</div>
        @if ($meta)
            <p class="mt-1 text-xs text-n-500 leading-relaxed">{{ $meta }}</p>
        @endif
    </div>
</div>
