@props([
    'lines' => 3,
    'card' => true,
])

@if ($card)
    <div aria-hidden="true" {{ $attributes->merge(['class' => 'ui-skeleton bg-surface border border-n-200 rounded-[var(--radius-card)] p-5 space-y-3']) }}>
        <div class="h-5 w-1/3 rounded-md bg-n-100"></div>
        @for ($i = 0; $i < $lines; $i++)
            <div class="h-4 {{ $i === $lines - 1 ? 'w-2/3' : 'w-full' }} rounded-md bg-n-100"></div>
        @endfor
    </div>
@else
    <div aria-hidden="true" {{ $attributes->merge(['class' => 'ui-skeleton space-y-2.5']) }}>
        @for ($i = 0; $i < $lines; $i++)
            <div class="h-4 {{ $i === $lines - 1 ? 'w-2/3' : 'w-full' }} rounded-md bg-n-100"></div>
        @endfor
    </div>
@endif
