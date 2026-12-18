@props([
    'title',
    'subtitle' => null,
    'backHref' => null,
    'backLabel' => 'Kembali',
    'breadcrumb' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6']) }}>
    <div class="space-y-1.5 min-w-0">
        @if ($backHref)
            <a href="{{ $backHref }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800 hover:underline min-h-10">
                <x-icon name="chev-left" class="size-4" />
                <span>{{ $backLabel }}</span>
            </a>
        @elseif ($breadcrumb || ! request()->routeIs('login'))
            <nav aria-label="Posisi halaman" class="text-sm font-medium text-n-600 flex items-center gap-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-brand-700 hover:underline">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-brand-800 font-semibold">{{ $breadcrumb ?? (request()->routeIs('dashboard') ? 'Dashboard' : $title) }}</span>
            </nav>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-[1.75rem] sm:text-[2rem] font-bold text-n-900 leading-tight tracking-tight">{{ $title }}</h1>
            @isset($badge)
                {{ $badge }}
            @endisset
        </div>

        @if ($subtitle)
            <p class="text-base text-n-600 leading-relaxed max-w-3xl">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            {{ $actions }}
        </div>
    @endisset
</div>
