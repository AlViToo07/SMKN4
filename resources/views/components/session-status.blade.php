@props([
    'status' => null,
    'reason' => null,
])

@php
    $reasons = \App\Support\SessionStatus::absenceReasons();
    $cfg = \App\Support\SessionStatus::uiMeta($status);
    $reasonLabel = $reason ? ($reasons[$reason] ?? ucfirst(str_replace('_', ' ', $reason))) : null;
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold leading-snug whitespace-nowrap ' . $cfg['badge_class']]) }}>
    <x-icon :name="$cfg['icon']" class="size-4 shrink-0" />
    <span>
        {{ $cfg['label'] }}@if(\App\Support\SessionStatus::requiresReason($status) && $reasonLabel) ({{ $reasonLabel }})@endif
    </span>
</span>
