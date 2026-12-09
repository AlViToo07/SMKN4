@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-10 px-6']) }}>
    <span class="inline-flex size-12 items-center justify-center rounded-full bg-n-100 text-n-600 mb-3">
        <x-icon :name="$icon" class="size-6" />
    </span>
    <h3 class="text-sm font-semibold text-n-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 text-xs text-n-500 max-w-md leading-relaxed">{{ $description }}</p>
    @endif
    @if (trim((string) $slot) !== '')
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
