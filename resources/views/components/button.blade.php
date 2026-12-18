@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
])

@php
    $variants = [
        'primary' => 'bg-brand-700 text-white border border-brand-700 hover:bg-brand-800 hover:border-brand-800 shadow-[var(--shadow-card)]',
        'secondary' => 'bg-surface text-n-800 border border-n-400 hover:bg-n-50 hover:border-n-500 shadow-[var(--shadow-card)]',
        'success' => 'bg-ok-700 text-white border border-ok-700 hover:bg-ok-800 hover:border-ok-800 shadow-[var(--shadow-card)]',
        'warn' => 'bg-warn-700 text-white border border-warn-700 hover:bg-warn-800 hover:border-warn-800 shadow-[var(--shadow-card)]',
        'danger' => 'bg-danger-600 text-white border border-danger-600 hover:bg-danger-700 hover:border-danger-700 shadow-[var(--shadow-card)]',
        'danger-outline' => 'bg-surface text-danger-700 border border-danger-600 hover:bg-danger-50',
        'ghost' => 'bg-transparent text-n-800 border border-transparent hover:bg-n-100',
    ];

    $sizes = [
        'md' => 'min-h-12 md:min-h-11 px-4 py-2.5 text-[0.9375rem] gap-2',
        'sm' => 'min-h-12 md:min-h-10 px-3.5 py-2 text-sm gap-1.5',
    ];

    $base = 'btn-interactive inline-flex items-center justify-center rounded-[var(--radius-control)] font-semibold cursor-pointer disabled:opacity-55 disabled:cursor-not-allowed whitespace-nowrap leading-snug';
    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-icon :name="$icon" class="{{ $size === 'sm' ? 'size-4' : 'size-4.5' }} shrink-0" />
        @endif
        <span>{{ $slot }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-icon :name="$icon" class="{{ $size === 'sm' ? 'size-4' : 'size-4.5' }} shrink-0" />
        @endif
        <span>{{ $slot }}</span>
    </button>
@endif
