@props([
    'logs' => collect(),
])

@php
    $actionMap = [
        'sign' => ['label' => 'Disahkan', 'tone' => 'brand', 'icon' => 'doc-check'],
        'resign' => ['label' => 'Disahkan Ulang', 'tone' => 'brand', 'icon' => 'doc-check'],
        'validate' => ['label' => 'Divalidasi', 'tone' => 'ok', 'icon' => 'shield-check'],
        'return' => ['label' => 'Dikembalikan', 'tone' => 'warn', 'icon' => 'uturn'],
    ];

    $roleLabels = [
        'guru' => 'Guru Pengajar',
        'waka_kurikulum' => 'Waka Kurikulum',
        'kepsek' => 'Kepala Sekolah',
        'admin' => 'Administrator',
    ];
@endphp

@if ($logs->isEmpty())
    <x-empty-state icon="clock" title="Belum ada riwayat legalisir" description="Pengesahan dan validasi jurnal akan tercatat permanen di lini masa ini." />
@else
    <ol class="relative border-l-2 border-n-200 ml-2 pl-5 space-y-4">
        @foreach ($logs as $log)
            @php
                $meta = $actionMap[$log->action] ?? ['label' => strtoupper((string) $log->action), 'tone' => 'neutral', 'icon' => 'info'];
                $roleText = $roleLabels[$log->role] ?? $log->role;
            @endphp
            <li class="relative">
                <span class="absolute -left-[27px] top-1 inline-flex size-3.5 rounded-full border-2 border-surface {{ $meta['tone'] === 'ok' ? 'bg-ok-700' : ($meta['tone'] === 'warn' ? 'bg-warn-700' : 'bg-brand-700') }}" aria-hidden="true"></span>
                <div class="rounded-[10px] border border-n-200 bg-n-50/70 p-3 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-status-badge :tone="$meta['tone']" :icon="$meta['icon']">{{ $meta['label'] }}</x-status-badge>
                            <span class="text-sm font-semibold text-n-900">{{ $log->name_snapshot }}</span>
                            <span class="text-xs text-n-500">({{ $roleText }})</span>
                        </div>
                        <time class="text-xs text-n-500 font-mono num-tabular" datetime="{{ $log->created_at?->toIso8601String() }}">
                            {{ $log->created_at?->format('d M Y H:i') }}
                        </time>
                    </div>

                    @if ($log->note)
                        <p class="text-xs sm:text-sm text-n-700 bg-surface border border-n-200 rounded-lg px-3 py-2">
                            "{{ $log->note }}"
                        </p>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-n-500">
                        <div class="flex items-center gap-1.5">
                            <span>Hash SHA-256:</span>
                            <code class="font-mono bg-surface border border-n-200 rounded px-1.5 py-0.5 text-n-700">{{ substr((string) $log->content_hash, 0, 12) }}…</code>
                        </div>
                        <button type="button" data-copy-hash="{{ $log->content_hash }}" class="inline-flex items-center gap-1 font-semibold text-brand-700 hover:text-brand-800 hover:underline cursor-pointer">
                            <x-icon name="copy" class="size-3.5" />
                            <span data-copy-label>Salin Hash</span>
                        </button>
                    </div>
                </div>
            </li>
        @endforeach
    </ol>
@endif
