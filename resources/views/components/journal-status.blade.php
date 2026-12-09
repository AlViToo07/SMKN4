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
            'class' => 'bg-brand-100 text-brand-800 border border-brand-200',
            'icon' => 'doc-check',
            'label' => 'Disahkan',
        ],
        'validated' => [
            'class' => 'bg-ok-100 text-ok-800 border border-ok-100',
            'icon' => 'shield-check',
            'label' => 'Divalidasi',
        ],
        'returned' => [
            'class' => 'bg-warn-100 text-warn-800 border border-warn-100',
            'icon' => 'uturn',
            'label' => 'Dikembalikan',
        ],
    ];

    $cfg = $map[$status] ?? [
        'class' => 'bg-n-100 text-n-700 border border-dashed border-n-400',
        'icon' => 'clock',
        'label' => 'Belum Diisi',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold leading-5 whitespace-nowrap ' . $cfg['class']]) }}>
    <x-icon :name="$cfg['icon']" class="size-3.5 shrink-0" />
    <span>{{ $cfg['label'] }}</span>
</span>
