@props([
    'rate' => null,
])

@if ($rate === null)
    <span class="inline-flex items-center gap-1.5 text-sm text-n-600">
        <x-icon name="clock" class="size-4" />
        <span>Tanpa jadwal</span>
    </span>
@else
    @php
        $numericRate = (float) $rate;
        if ($numericRate >= 80) {
            $barClass = 'bg-ok-700';
            $textClass = 'text-ok-800';
            $icon = 'check-circle';
            $tier = 'Baik';
        } elseif ($numericRate >= 50) {
            $barClass = 'bg-warn-600';
            $textClass = 'text-warn-800';
            $icon = 'warn';
            $tier = 'Perhatian';
        } else {
            $barClass = 'bg-danger-600';
            $textClass = 'text-danger-800';
            $icon = 'x-circle';
            $tier = 'Rendah';
        }
        $width = max(0, min($numericRate, 100));
    @endphp
    <div {{ $attributes->merge(['class' => 'flex items-center gap-2.5 num-tabular min-w-[150px]']) }}>
        <div class="flex-1 h-2.5 rounded-full bg-n-100 overflow-hidden" aria-hidden="true">
            <div class="ui-bar-fill h-full rounded-full {{ $barClass }}" style="width: {{ $width }}%"></div>
        </div>
        <span class="inline-flex items-center gap-1 text-sm font-semibold {{ $textClass }} shrink-0">
            <x-icon :name="$icon" class="size-4" />
            <span>{{ $numericRate }}%</span>
            <span class="sr-only">({{ $tier }})</span>
        </span>
    </div>
@endif
