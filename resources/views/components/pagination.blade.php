@props([
    'paginator' => null,
])

@if ($paginator && method_exists($paginator, 'hasPages') && $paginator->hasPages())
    <div {{ $attributes->merge(['class' => 'mt-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-[12px] bg-surface border border-n-200 px-4 py-3 text-sm text-n-700']) }}>
        <div class="num-tabular">
            Menampilkan <span class="font-semibold text-n-900">{{ $paginator->firstItem() ?? 0 }}</span>–<span class="font-semibold text-n-900">{{ $paginator->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-n-900">{{ $paginator->total() }}</span> data
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="min-h-11 inline-flex items-center gap-1.5 rounded-[9px] border border-n-200 bg-n-50 px-3.5 py-2 text-n-500 cursor-not-allowed">
                    <x-icon name="chev-left" class="size-4" />
                    <span>Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn-interactive min-h-11 inline-flex items-center gap-1.5 rounded-[9px] border border-n-400 bg-surface px-3.5 py-2 font-semibold text-n-900 hover:bg-n-50">
                    <x-icon name="chev-left" class="size-4" />
                    <span>Sebelumnya</span>
                </a>
            @endif

            <span class="px-2.5 font-semibold text-n-800 num-tabular">Hal. {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn-interactive min-h-11 inline-flex items-center gap-1.5 rounded-[9px] border border-n-400 bg-surface px-3.5 py-2 font-semibold text-n-900 hover:bg-n-50">
                    <span>Berikutnya</span>
                    <x-icon name="chev-right" class="size-4" />
                </a>
            @else
                <span class="min-h-11 inline-flex items-center gap-1.5 rounded-[9px] border border-n-200 bg-n-50 px-3.5 py-2 text-n-500 cursor-not-allowed">
                    <span>Berikutnya</span>
                    <x-icon name="chev-right" class="size-4" />
                </span>
            @endif
        </div>
    </div>
@endif
