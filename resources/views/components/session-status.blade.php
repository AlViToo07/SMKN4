@props([
    'status' => null,
    'reason' => null,
])

@php
    $reasons = [
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'dinas' => 'Dinas Luar',
        'tanpa_keterangan' => 'Tanpa Keterangan',
    ];

    $map = [
        'held' => [
            'class' => 'bg-surface border-[1.5px] border-n-400 text-n-800',
            'icon' => 'check-circle',
            'label' => 'Terlaksana',
        ],
        'replaced' => [
            'class' => 'bg-surface border-[1.5px] border-info-700 text-info-800',
            'icon' => 'swap',
            'label' => 'Digantikan',
        ],
        'teacher_absent' => [
            'class' => 'bg-surface border-[1.5px] border-danger-600 text-danger-700',
            'icon' => 'user-minus',
            'label' => 'Guru Berhalangan',
        ],
    ];

    $cfg = $map[$status] ?? [
        'class' => 'bg-surface border-[1.5px] border-n-300 text-n-600',
        'icon' => 'info',
        'label' => $status ? (string) $status : 'Belum Dicatat',
    ];

    $reasonLabel = $reason ? ($reasons[$reason] ?? ucfirst(str_replace('_', ' ', $reason))) : null;
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold leading-5 whitespace-nowrap ' . $cfg['class']]) }}>
    <x-icon :name="$cfg['icon']" class="size-3.5 shrink-0" />
    <span>
        {{ $cfg['label'] }}@if($status === 'teacher_absent' && $reasonLabel) ({{ $reasonLabel }})@endif
    </span>
</span>
