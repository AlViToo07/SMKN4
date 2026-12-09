@props([
    'variant' => 'info',
    'title' => null,
    'icon' => null,
])

@php
    $styles = [
        'info' => ['wrap' => 'bg-info-50 border-info-100 text-info-800', 'icon' => 'info', 'role' => 'status'],
        'ok' => ['wrap' => 'bg-ok-50 border-ok-100 text-ok-800', 'icon' => 'check-circle', 'role' => 'status'],
        'warn' => ['wrap' => 'bg-warn-50 border-warn-100 text-warn-800', 'icon' => 'warn', 'role' => 'alert'],
        'danger' => ['wrap' => 'bg-danger-50 border-danger-100 text-danger-800', 'icon' => 'x-circle', 'role' => 'alert'],
        'brand' => ['wrap' => 'bg-brand-50 border-brand-100 text-brand-800', 'icon' => 'info', 'role' => 'status'],
    ];

    $cfg = $styles[$variant] ?? $styles['info'];
    $resolvedIcon = $icon ?? $cfg['icon'];
@endphp

<div role="{{ $cfg['role'] }}" {{ $attributes->merge(['class' => 'rounded-[12px] border p-4 text-sm flex items-start gap-3 ' . $cfg['wrap']]) }}>
    <x-icon :name="$resolvedIcon" class="size-5 shrink-0 mt-0.5" />
    <div class="flex-1 min-w-0 space-y-1">
        @if ($title)
            <div class="font-semibold">{{ $title }}</div>
        @endif
        <div class="text-xs sm:text-sm leading-relaxed">
            {{ $slot }}
        </div>
    </div>
    @isset($action)
        <div class="shrink-0">
            {{ $action }}
        </div>
    @endisset
</div>
