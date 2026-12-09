@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
])

@php
    $variants = [
        'primary' => 'bg-brand-700 text-surface border border-brand-700 hover:bg-brand-800 hover:border-brand-800 shadow-xs',
        'secondary' => 'bg-surface text-n-800 border border-n-400 hover:bg-n-50 shadow-xs',
        'success' => 'bg-ok-700 text-surface border border-ok-700 hover:bg-ok-800 hover:border-ok-800 shadow-xs',
        'warn' => 'bg-warn-700 text-surface border border-warn-700 hover:bg-warn-800 hover:border-warn-800 shadow-xs',
        'danger' => 'bg-danger-600 text-surface border border-danger-600 hover:bg-danger-700 hover:border-danger-700 shadow-xs',
        'danger-outline' => 'bg-surface text-danger-700 border border-danger-600 hover:bg-danger-50',
        'ghost' => 'bg-transparent text-n-700 border border-transparent hover:bg-n-100',
    ];

    $sizes = [
        'md' => 'min-h-11 px-4 py-2.5 text-sm gap-2',
        'sm' => 'min-h-11 md:min-h-9 px-3 py-1.5 text-xs gap-1.5',
    ];

    $base = 'inline-flex items-center justify-center rounded-[10px] font-semibold transition-colors cursor-pointer disabled:opacity-55 disabled:cursor-not-allowed whitespace-nowrap';
    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-icon :name="$icon" class="{{ $size === 'sm' ? 'size-3.5' : 'size-4' }} shrink-0" />
        @endif
        <span>{{ $slot }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-icon :name="$icon" class="{{ $size === 'sm' ? 'size-3.5' : 'size-4' }} shrink-0" />
        @endif
        <span>{{ $slot }}</span>
    </button>
@endif
