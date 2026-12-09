@props([
    'teacher' => null,
    'isSelf' => true,
    'label' => 'Guru Pelaksana Aktual',
    'helper' => null,
])

@php
    $name = $teacher?->name ?? 'Akun Guru Belum Terhubung';
    $nip = $teacher?->employee_no ?? '—';
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = collect($parts)->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp

<div role="group" aria-label="{{ $label }}" {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    <div class="text-xs font-semibold text-n-700">{{ $label }}</div>
    <div class="flex items-center justify-between gap-3 rounded-[10px] border-[1.5px] border-dashed border-n-400 bg-n-50 px-3.5 py-2.5 min-h-11">
        <div class="flex items-center gap-3 min-w-0">
            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-surface" aria-hidden="true">
                {{ $initials ?: 'GR' }}
            </span>
            <div class="min-w-0">
                <div class="text-sm font-semibold text-n-900 truncate">{{ $name }}</div>
                <div class="text-xs text-n-500 font-mono num-tabular">NIP / Kode: {{ $nip }}</div>
            </div>
        </div>
        <span class="inline-flex items-center gap-1 rounded-full bg-brand-100 px-2.5 py-1 text-xs font-bold text-brand-800 shrink-0">
            <x-icon name="lock" class="size-3.5" />
            <span>{{ $isSelf ? 'Ini Anda' : 'Terkunci' }}</span>
        </span>
    </div>
    @if ($helper)
        <p class="text-xs text-n-500">{{ $helper }}</p>
    @endif
</div>
