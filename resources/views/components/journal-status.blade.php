@props([
    'status' => null,
])

@php
    $map = [
        'draft' => [
            'class' => 'bg-n-100 text-n-800 border border-n-300',
            'icon' => 'pencil',
            'label' => 'Draf',
        ],
        'signed' => [
            'class' => 'bg-info-100 text-info-800 border border-info-700/30',
            'icon' => 'doc-check',
            'label' => 'Disahkan',
        ],
        'validated' => [
            'class' => 'bg-ok-100 text-ok-800 border border-ok-700/30',
            'icon' => 'check-double',
            'label' => 'Divalidasi',
        ],
        'returned' => [
            'class' => 'bg-warn-50 text-warn-800 border border-warn-600/40',
            'icon' => 'uturn',
            'label' => 'Dikembalikan',
        ],
    ];

    $cfg = $map[$status] ?? [
        'class' => 'bg-n-50 text-n-800 border-[1.5px] border-dashed border-n-400',
        'icon' => 'clock',
        'label' => 'Belum Diisi',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold leading-snug whitespace-nowrap transition-colors duration-150 ' . $cfg['class']]) }}>
    <x-icon :name="$cfg['icon']" class="size-4 shrink-0" />
    <span>{{ $cfg['label'] }}</span>
</span>
