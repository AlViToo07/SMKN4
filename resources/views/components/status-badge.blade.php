@props([
    'tone' => 'neutral',
    'icon' => null,
    'status' => null,
    'outlined' => false,
])

@php
    $statusMap = [
        // Correction statuses
        'pending' => ['tone' => 'warn', 'icon' => 'clock', 'label' => 'Menunggu Kurikulum'],
        'approved' => ['tone' => 'ok', 'icon' => 'check-circle', 'label' => 'Disetujui'],
        'rejected' => ['tone' => 'danger', 'icon' => 'x-circle', 'label' => 'Ditolak'],
        // Import statuses
        'preview' => ['tone' => 'warn', 'icon' => 'clock', 'label' => 'Pratinjau'],
        'confirmed' => ['tone' => 'ok', 'icon' => 'check-circle', 'label' => 'Terkonfirmasi'],
        'cancelled' => ['tone' => 'neutral', 'icon' => 'x-circle', 'label' => 'Dibatalkan'],
        'valid' => ['tone' => 'ok', 'icon' => 'check-circle', 'label' => 'Valid'],
        'error' => ['tone' => 'danger', 'icon' => 'x-circle', 'label' => 'Galat'],
        // Generic active/inactive
        'active' => ['tone' => 'ok', 'icon' => 'check-circle', 'label' => 'Aktif'],
        'inactive' => ['tone' => 'neutral', 'icon' => 'x-circle', 'label' => 'Nonaktif'],
    ];

    $mapped = $status ? ($statusMap[$status] ?? null) : null;
    $resolvedTone = $mapped['tone'] ?? $tone;
    $resolvedIcon = $icon ?? ($mapped['icon'] ?? null);
    $resolvedLabel = trim((string) $slot) !== '' ? $slot : ($mapped['label'] ?? $status);

    $filledTones = [
        'neutral' => 'bg-n-100 text-n-800 border border-n-300',
        'brand' => 'bg-brand-100 text-brand-900 border border-brand-200',
        'ok' => 'bg-ok-100 text-ok-800 border border-ok-700/25',
        'warn' => 'bg-warn-50 text-warn-800 border border-warn-600/30',
        'danger' => 'bg-danger-100 text-danger-800 border border-danger-600/25',
        'info' => 'bg-info-100 text-info-800 border border-info-700/25',
    ];

    $outlinedTones = [
        'neutral' => 'bg-surface text-n-800 border-[1.5px] border-n-400',
        'brand' => 'bg-surface text-brand-800 border-[1.5px] border-brand-600',
        'ok' => 'bg-surface text-ok-800 border-[1.5px] border-ok-700',
        'warn' => 'bg-surface text-warn-800 border-[1.5px] border-warn-700',
        'danger' => 'bg-surface text-danger-800 border-[1.5px] border-danger-600',
        'info' => 'bg-surface text-info-800 border-[1.5px] border-info-700',
    ];

    $toneClass = $outlined
        ? ($outlinedTones[$resolvedTone] ?? $outlinedTones['neutral'])
        : ($filledTones[$resolvedTone] ?? $filledTones['neutral']);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold leading-snug whitespace-nowrap transition-colors duration-150 ' . $toneClass]) }}>
    @if ($resolvedIcon)
        <x-icon :name="$resolvedIcon" class="size-4 shrink-0" />
    @endif
    <span>{{ $resolvedLabel }}</span>
</span>
