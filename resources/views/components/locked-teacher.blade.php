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

<div role="group" aria-label="{{ $label }}" {{ $attributes->merge(['class' => 'space-y-2']) }}>
    <div class="text-[0.9375rem] font-semibold text-n-800">{{ $label }}</div>
    <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 rounded-[10px] border-[1.5px] border-dashed border-n-400 bg-n-50 px-4 py-3 min-h-12">
        <div class="flex items-center gap-3 min-w-0">
            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-surface" aria-hidden="true">
                {{ $initials ?: 'GR' }}
            </span>
            <div class="min-w-0">
                <div class="text-base font-semibold text-n-900 truncate">{{ $name }}</div>
                <div class="text-sm text-n-600 font-mono num-tabular">NIP / Kode: {{ $nip }}</div>
            </div>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-100 border border-brand-200 px-3 py-1 text-sm font-bold text-brand-900 shrink-0">
            <x-icon name="lock" class="size-4" />
            <span>{{ $isSelf ? 'Ini Anda' : 'Terkunci' }}</span>
        </span>
    </div>
    @if ($helper)
        <p class="text-sm text-n-600 leading-relaxed">{{ $helper }}</p>
    @endif
</div>
