@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-10 px-6']) }}>
    <span class="inline-flex size-14 items-center justify-center rounded-full bg-n-100 text-n-700 mb-3.5">
        <x-icon :name="$icon" class="size-7" />
    </span>
    <h3 class="text-lg font-semibold text-n-900 leading-snug">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1.5 text-sm sm:text-base text-n-600 max-w-lg leading-relaxed">{{ $description }}</p>
    @endif
    @if (trim((string) $slot) !== '')
        <div class="mt-5">
            {{ $slot }}
        </div>
    @endif
</div>
