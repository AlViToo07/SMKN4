@props([
    'variant' => 'info',
    'title' => null,
    'icon' => null,
])

@php
    $styles = [
        'info' => ['wrap' => 'bg-info-50 border-info-700/25 text-info-800', 'icon' => 'info', 'role' => 'status'],
        'ok' => ['wrap' => 'bg-ok-50 border-ok-700/25 text-ok-800', 'icon' => 'check-circle', 'role' => 'status'],
        'warn' => ['wrap' => 'bg-warn-50 border-warn-600/35 text-warn-800', 'icon' => 'warn', 'role' => 'alert'],
        'danger' => ['wrap' => 'bg-danger-50 border-danger-600/30 text-danger-800', 'icon' => 'x-circle', 'role' => 'alert'],
        'brand' => ['wrap' => 'bg-brand-50 border-brand-200 text-brand-900', 'icon' => 'info', 'role' => 'status'],
    ];

    $cfg = $styles[$variant] ?? $styles['info'];
    $resolvedIcon = $icon ?? $cfg['icon'];
@endphp

<div role="{{ $cfg['role'] }}" {{ $attributes->merge(['class' => 'ui-fade-in rounded-[12px] border p-4 text-[0.9375rem] flex items-start gap-3 leading-relaxed ' . $cfg['wrap']]) }}>
    <x-icon :name="$resolvedIcon" class="size-5 shrink-0 mt-0.5" />
    <div class="flex-1 min-w-0 space-y-1">
        @if ($title)
            <div class="font-semibold text-base">{{ $title }}</div>
        @endif
        <div class="text-sm sm:text-[0.9375rem] leading-relaxed">
            {{ $slot }}
        </div>
    </div>
    @isset($action)
        <div class="shrink-0">
            {{ $action }}
        </div>
    @endisset
</div>
