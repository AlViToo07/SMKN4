@extends('layouts.app')

@section('title', 'Validasi Jurnal')

@section('content')
@php
    $docTypeFilter = $docTypeFilter ?? 'all';
    $filterTabs = [
        ['key' => 'signed', 'label' => 'Menunggu Validasi', 'href' => route('journals.validation', ['status' => 'signed', 'document_type' => $docTypeFilter])],
        ['key' => 'validated', 'label' => 'Divalidasi', 'href' => route('journals.validation', ['status' => 'validated', 'document_type' => $docTypeFilter])],
        ['key' => 'returned', 'label' => 'Dikembalikan', 'href' => route('journals.validation', ['status' => 'returned', 'document_type' => $docTypeFilter])],
        ['key' => 'all', 'label' => 'Semua', 'href' => route('journals.validation', ['status' => 'all', 'document_type' => $docTypeFilter])],
    ];
    $docTypeTabs = [
        ['key' => 'all', 'label' => 'Semua Jenis', 'href' => route('journals.validation', ['status' => $statusFilter, 'document_type' => 'all'])],
        ['key' => 'pelajaran', 'label' => 'Pelajaran', 'href' => route('journals.validation', ['status' => $statusFilter, 'document_type' => 'pelajaran'])],
        ['key' => 'perwalian', 'label' => 'Perwalian', 'href' => route('journals.validation', ['status' => $statusFilter, 'document_type' => 'perwalian'])],
        ['key' => 'cocurricular_journal', 'label' => 'Kokurikuler', 'href' => route('journals.validation', ['status' => $statusFilter, 'document_type' => 'cocurricular_journal'])],
    ];
@endphp

<x-page-header
    title="Validasi Jurnal Pembelajaran, Perwalian & Kokurikuler"
    breadcrumb="Validasi Jurnal"
    subtitle="Tinjau jurnal yang telah disahkan guru atau fasilitator, lalu validasi untuk mengunci atau kembalikan dengan catatan perbaikan.">
    <x-slot:actions>
        <span class="hidden lg:inline-flex items-center gap-2 rounded-full bg-n-100 border border-n-200 px-3.5 py-1.5 text-sm font-medium text-n-800">
            <span>Pintasan:</span>
            <kbd class="rounded bg-surface border border-n-300 px-2 py-0.5 font-mono text-sm">J</kbd> /
            <kbd class="rounded bg-surface border border-n-300 px-2 py-0.5 font-mono text-sm">K</kbd>
            <span>pindah baris</span>
        </span>
    </x-slot:actions>
</x-page-header>

<div class="mb-6 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-tabs :items="$filterTabs" :active="$statusFilter" />
        <div class="text-sm text-n-700 num-tabular">
            Menampilkan <strong class="text-n-900">{{ $journals->count() }}</strong> dari <strong class="text-n-900">{{ $journals->total() }}</strong> jurnal
        </div>
    </div>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <x-tabs :items="$docTypeTabs" :active="$docTypeFilter" />

        <form method="GET" action="{{ route('journals.validation') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <input type="hidden" name="document_type" value="{{ $docTypeFilter }}">
            <label for="val-from" class="sr-only">Dari tanggal</label>
            <x-input id="val-from" type="date" name="from" value="{{ $fromFilter ?? '' }}" class="!w-auto" title="Dari tanggal" />
            <span class="text-sm text-n-600">s/d</span>
            <label for="val-to" class="sr-only">Sampai tanggal</label>
            <x-input id="val-to" type="date" name="to" value="{{ $toFilter ?? '' }}" class="!w-auto" title="Sampai tanggal" />
            <label for="val-q" class="sr-only">Cari guru atau materi</label>
            <x-input id="val-q" name="q" value="{{ $search ?? '' }}" placeholder="Cari guru / topik..." class="!w-48" />
            <x-button type="submit" variant="secondary" size="sm" icon="search">Filter</x-button>
            @if (! empty($fromFilter) || ! empty($toFilter) || ! empty($search))
                <x-button variant="ghost" size="sm" :href="route('journals.validation', ['status' => $statusFilter, 'document_type' => $docTypeFilter])">Reset</x-button>
            @endif
        </form>
    </div>
</div>

@if ($journals->isEmpty())
    <x-card>
        <x-empty-state icon="check-double" title="Tidak ada jurnal pada filter ini" description="Semua jurnal pada status dan jenis terpilih telah diproses atau belum ada kiriman baru." />
    </x-card>
@else
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Kolom Kiri: Daftar Antrean --}}
        <div class="lg:col-span-5 space-y-3" role="listbox" aria-label="Daftar jurnal menunggu tinjauan">
            @foreach ($journals as $idx => $j)
                @php
                    $isSelected = $idx === 0;
                    $isCocur = $j instanceof \App\Models\CocurricularJournal;
                    $itemKey = ($isCocur ? 'c-' : 't-') . $j->id;
                    $typeBadge = $isCocur ? 'Kokurikuler' : ($j->kind === 'perwalian' ? 'Perwalian' : 'Pelajaran');
                    $typeTone = $isCocur ? 'brand' : ($j->kind === 'perwalian' ? 'info' : 'neutral');
                @endphp
                <button type="button"
                    data-validation-item="{{ $itemKey }}"
                    role="option"
                    aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                    class="card-interactive w-full text-left rounded-[var(--radius-card)] border p-4 cursor-pointer {{ $isSelected ? 'bg-brand-50 border-brand-600 ring-1 ring-brand-600' : 'bg-surface border-n-200 hover:border-n-400' }}">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0">
                            <div class="text-base font-bold text-n-900 truncate">{{ $j->documentTitle() }}</div>
                            <div class="mt-0.5 text-sm text-n-700 truncate">{{ $j->teacher?->name ?? 'Pelaksana tidak tercatat' }}</div>
                        </div>
                        <x-journal-status :status="$j->status" />
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm text-n-600 num-tabular">
                        <span class="inline-flex items-center gap-2">
                            <x-status-badge :tone="$typeTone" icon="book">{{ $typeBadge }}</x-status-badge>
                            <span>{{ $j->date->translatedFormat('d M Y') }}</span>
                        </span>
                        @if (! $isCocur)
                            <x-session-status :status="$j->session_status" :reason="$j->absence_reason" />
                        @endif
                    </div>

                    @if (! $isCocur && $j->topic)
                        <p class="mt-2.5 text-sm text-n-800 line-clamp-1">
                            <span class="font-semibold">Materi:</span> {{ $j->topic }}
                        </p>
                    @elseif ($isCocur && $j->activity)
                        <p class="mt-2.5 text-sm text-n-800 line-clamp-1">
                            <span class="font-semibold">Kegiatan:</span> {{ $j->activity }}
                        </p>
                    @endif
                </button>
            @endforeach
        </div>

        {{-- Kolom Kanan: Panel Detail & Keputusan --}}
        <div id="validation-detail-panel" class="lg:col-span-7 lg:sticky lg:top-20">
            @foreach ($journals as $idx => $j)
                @php
                    $isCocur = $j instanceof \App\Models\CocurricularJournal;
                    $itemKey = ($isCocur ? 'c-' : 't-') . $j->id;
                    $typeBadge = $isCocur ? 'Kokurikuler' : ($j->kind === 'perwalian' ? 'Perwalian' : 'Pelajaran');
                    $typeTone = $isCocur ? 'brand' : ($j->kind === 'perwalian' ? 'info' : 'neutral');
                @endphp
                <div data-validation-detail="{{ $itemKey }}" class="{{ $idx === 0 ? '' : 'hidden' }} ui-fade-in bg-surface border border-n-200 rounded-[var(--radius-card)] shadow-[var(--shadow-card)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-n-200 bg-n-50/70 flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1 min-w-0">
                            <div class="text-sm font-semibold text-brand-700 num-tabular">
                                {{ $j->documentSubtitle() }}
                            </div>
                            <h2 class="text-[1.25rem] sm:text-[1.375rem] font-bold text-n-900 leading-snug">{{ $j->documentTitle() }}</h2>
                            <div class="text-sm text-n-700">
                                Pelaksana: <strong>{{ $j->teacher?->name ?? '—' }}</strong> ({{ $j->teacher?->employee_no ?? '—' }})
                                @if (! $isCocur)
                                    &bull; Ruang: <strong>{{ $j->room ?: '—' }}</strong>
                                @else
                                    &bull; Lokasi: <strong>{{ $j->location ?: '—' }}</strong>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-status-badge :tone="$typeTone" icon="book">{{ $typeBadge }}</x-status-badge>
                            <x-journal-status :status="$j->status" />
                            @if (! $isCocur)
                                <x-session-status :status="$j->session_status" :reason="$j->absence_reason" />
                            @endif
                        </div>
                    </div>

                    <div class="p-5 space-y-5 text-base">
                        @if (! $isCocur)
                            @if ($j->cocurricularSession)
                                <x-alert variant="info" icon="calendar" title="Tautan Sesi Kokurikuler">
                                    {{ $j->cocurricularSession->title }} ({{ $j->cocurricularSession->date?->translatedFormat('d M Y') }}){{ $j->cocurricularSession->status === 'cancelled' ? ' [DIBATALKAN]' : '' }}
                                </x-alert>
                            @endif
                            <div>
                                <div class="text-sm font-semibold text-n-700 mb-1.5">Materi / Topik Pembelajaran</div>
                                <div class="rounded-[10px] bg-n-50 border border-n-200 px-4 py-3 font-semibold text-n-900 leading-relaxed">
                                    {{ $j->topic ?: '— (Tidak diisi)' }}
                                </div>
                            </div>
                        @else
                            <div class="text-sm text-n-700">
                                <strong>Rombel Peserta:</strong> {{ implode(', ', $j->class_group_names ?? []) ?: '—' }}
                            </div>
                        @endif

                        <div>
                            <div class="text-sm font-semibold text-n-700 mb-1.5">Uraian Kegiatan</div>
                            <div class="rounded-[10px] bg-n-50 border border-n-200 px-4 py-3 text-n-900 whitespace-pre-line leading-[1.6]">{{ $j->activity ?: '—' }}</div>
                        </div>

                        @if ($j->validation_note)
                            <x-alert variant="{{ $j->status === 'returned' ? 'warn' : 'ok' }}" title="Catatan Validasi Sebelumnya">
                                {{ $j->validation_note }}
                            </x-alert>
                        @endif
                    </div>

                    <div class="px-5 py-4 border-t border-n-200 bg-n-50 flex flex-wrap items-center justify-between gap-3">
                        <x-button variant="secondary" size="sm" :href="$j->detailUrl()" icon="eye">
                            Pantau Detail Lengkap
                        </x-button>

                        @if ($j->status === 'signed')
                            <div class="flex flex-wrap items-center gap-3">
                                <x-button type="button" variant="danger-outline" icon="uturn"
                                    onclick="openConfirmModal({
                                        formId: 'return-form-{{ $itemKey }}',
                                        title: 'Kembalikan Jurnal ke Pelaksana',
                                        summary: '{{ $j->documentTitle() }} ({{ $j->teacher?->name }})',
                                        message: 'Guru/fasilitator akan menerima catatan perbaikan Anda dan harus mengesahkan ulang jurnalnya.',
                                        submitLabel: 'Kembalikan',
                                        variant: 'danger',
                                        showNote: true,
                                        requireNote: true,
                                        noteFieldName: 'validation_note',
                                        noteLabel: 'Catatan Revisi'
                                    })">
                                    Kembalikan…
                                </x-button>

                                <x-button type="button" variant="success" icon="check-double"
                                    onclick="openConfirmModal({
                                        formId: 'validate-form-{{ $itemKey }}',
                                        title: 'Validasi & Kunci Jurnal',
                                        summary: '{{ $j->documentTitle() }} ({{ $j->teacher?->name }})',
                                        message: 'Jurnal akan divalidasi sebagai bukti pelaksanaan resmi dan dikunci permanen.',
                                        submitLabel: 'Ya, Validasi Jurnal',
                                        variant: 'ok',
                                        showNote: true,
                                        requireNote: false,
                                        noteFieldName: 'validation_note',
                                        noteLabel: 'Catatan Validasi (Opsional)'
                                    })">
                                    Validasi Jurnal…
                                </x-button>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Hidden Forms di luar DOM switching --}}
    @foreach ($journals as $j)
        @if ($j->status === 'signed')
            @php
                $isCocur = $j instanceof \App\Models\CocurricularJournal;
                $itemKey = ($isCocur ? 'c-' : 't-') . $j->id;
                $actionUrl = $isCocur
                    ? route('cocurricular.journal.validate', $j)
                    : route('journals.validate', $j);
            @endphp
            <form id="validate-form-{{ $itemKey }}" method="POST" action="{{ $actionUrl }}" class="hidden">
                @csrf
                <input type="hidden" name="decision" value="validate">
                <input type="hidden" name="validation_note" value="">
            </form>
            <form id="return-form-{{ $itemKey }}" method="POST" action="{{ $actionUrl }}" class="hidden">
                @csrf
                <input type="hidden" name="decision" value="return">
                <input type="hidden" name="validation_note" value="">
            </form>
        @endif
    @endforeach

    <x-pagination :paginator="$journals" />

    <script>
        (function () {
            const items = Array.from(document.querySelectorAll('[data-validation-item]'));
            const details = Array.from(document.querySelectorAll('[data-validation-detail]'));
            if (!items.length) return;

            let activeIdx = 0;

            function selectIndex(idx) {
                if (idx < 0 || idx >= items.length) return;
                activeIdx = idx;
                const targetId = items[idx].getAttribute('data-validation-item');

                items.forEach((el, i) => {
                    const selected = i === idx;
                    el.setAttribute('aria-selected', selected ? 'true' : 'false');
                    el.classList.toggle('bg-brand-50', selected);
                    el.classList.toggle('border-brand-600', selected);
                    el.classList.toggle('ring-1', selected);
                    el.classList.toggle('ring-brand-600', selected);
                    el.classList.toggle('bg-surface', !selected);
                    el.classList.toggle('border-n-200', !selected);
                });

                details.forEach((panel) => {
                    panel.classList.toggle('hidden', panel.getAttribute('data-validation-detail') !== targetId);
                });
            }

            items.forEach((btn, idx) => {
                btn.addEventListener('click', () => {
                    selectIndex(idx);
                    if (window.innerWidth < 1024) {
                        document.getElementById('validation-detail-panel')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            });

            document.addEventListener('keydown', (e) => {
                const tag = document.activeElement?.tagName;
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
                const modal = document.getElementById('confirm-modal');
                if (modal && !modal.classList.contains('hidden')) return;

                if (e.key === 'j' || e.key === 'J' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectIndex(Math.min(items.length - 1, activeIdx + 1));
                } else if (e.key === 'k' || e.key === 'K' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectIndex(Math.max(0, activeIdx - 1));
                }
            });
        })();
    </script>
@endif
@endsection
