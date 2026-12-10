@props([
    'text',
])

<span role="tooltip" {{ $attributes->merge(['class' => 'sidebar-tooltip hidden lg:inline-flex items-center whitespace-nowrap rounded-lg bg-n-900 px-3 py-1.5 text-sm font-medium text-surface shadow-[var(--shadow-elevated)] border border-n-700 z-50']) }}>
    {{ $text }}
</span>
