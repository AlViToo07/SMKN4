@extends('layouts.app')

@section('title', 'Validasi Jurnal Pembelajaran')

@section('content')
@php
    $filterTabs = [
        ['key' => 'signed', 'label' => 'Menunggu Validasi', 'href' => route('journals.validation', ['status' => 'signed'])],
        ['key' => 'validated', 'label' => 'Divalidasi', 'href' => route('journals.validation', ['status' => 'validated'])],
        ['key' => 'returned', 'label' => 'Dikembalikan', 'href' => route('journals.validation', ['status' => 'returned'])],
        ['key' => 'all', 'label' => 'Semua', 'href' => route('journals.validation', ['status' => 'all'])],
    ];
@endphp

<x-page-header
    title="Validasi Jurnal Pembelajaran"
    subtitle="Tinjau jurnal yang telah disahkan guru, lalu validasi untuk mengunci atau kembalikan dengan catatan perbaikan.">
    <x-slot:actions>
        <span class="hidden lg:inline-flex items-center gap-1.5 rounded-full bg-n-100 px-3 py-1.5 text-xs font-medium text-n-700">
            <span>Pintasan:</span>
            <kbd class="rounded bg-surface border border-n-300 px-1.5 py-0.5 font-mono text-[11px]">J</kbd> /
            <kbd class="rounded bg-surface border border-n-300 px-1.5 py-0.5 font-mono text-[11px]">K</kbd>
            <span>pindah baris</span>
        </span>
    </x-slot:actions>
</x-page-header>

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <x-tabs :items="$filterTabs" :active="$statusFilter" />
    <div class="text-xs text-n-500 num-tabular">
        Menampilkan <strong class="text-n-900">{{ $journals->count() }}</strong> dari <strong class="text-n-900">{{ $journals->total() }}</strong> jurnal
    </div>
</div>

@if ($journals->isEmpty())
    <x-card>
        <x-empty-state icon="shield-check" title="Tidak ada jurnal pada filter ini" description="Semua jurnal pada status terpilih telah diproses atau belum ada kiriman baru dari guru." />
    </x-card>
@else
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Kolom Kiri: Daftar Antrean --}}
        <div class="lg:col-span-5 space-y-2.5" role="listbox" aria-label="Daftar jurnal menunggu tinjauan">
            @foreach ($journals as $idx => $j)
                @php($isSelected = $idx === 0)
                <button type="button"
                    data-validation-item="{{ $j->id }}"
                    role="option"
                    aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                    class="w-full text-left rounded-[14px] border p-4 transition-colors cursor-pointer {{ $isSelected ? 'bg-brand-50/70 border-brand-500 ring-1 ring-brand-500' : 'bg-surface border-n-200 hover:border-n-400' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-n-900 truncate">{{ $j->classGroup->name }} — {{ $j->subject->name }}</div>
                            <div class="mt-0.5 text-xs text-n-600 truncate">{{ $j->teacher?->name ?? 'Guru tidak tercatat' }}</div>
                        </div>
                        <x-journal-status :status="$j->status" />
                    </div>

                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-n-500 num-tabular">
                        <span>{{ $j->date->format('d M Y') }} · Jam {{ $j->period_start }}–{{ $j->period_end }}</span>
                        <x-session-status :status="$j->session_status" :reason="$j->absence_reason" />
                    </div>

                    @if ($j->topic)
                        <p class="mt-2 text-xs text-n-700 line-clamp-1">
                            <span class="font-semibold">Materi:</span> {{ $j->topic }}
                        </p>
                    @endif
                </button>
            @endforeach
        </div>

        {{-- Kolom Kanan: Panel Detail & Keputusan --}}
        <div id="validation-detail-panel" class="lg:col-span-7 lg:sticky lg:top-6">
            @foreach ($journals as $idx => $j)
                <div data-validation-detail="{{ $j->id }}" class="{{ $idx === 0 ? '' : 'hidden' }} bg-surface border border-n-200 rounded-[14px] shadow-[var(--shadow-card)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-n-200 bg-n-50/60 flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1 min-w-0">
                            <div class="text-xs font-semibold text-brand-700 num-tabular">
                                {{ $j->date->translatedFormat('l, d F Y') }} &bull; Jam ke-{{ $j->period_start }}–{{ $j->period_end }} ({{ substr((string) $j->starts_at, 0, 5) }}–{{ substr((string) $j->ends_at, 0, 5) }})
                            </div>
                            <h2 class="text-lg font-bold text-n-900">{{ $j->classGroup->name }} — {{ $j->subject->name }}</h2>
                            <div class="text-xs text-n-600">
                                Pelaksana: <strong>{{ $j->teacher?->name ?? '—' }}</strong> ({{ $j->teacher?->employee_no ?? '—' }}) &bull; Ruang: <strong>{{ $j->room ?: '—' }}</strong>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-journal-status :status="$j->status" />
                            <x-session-status :status="$j->session_status" :reason="$j->absence_reason" />
                        </div>
                    </div>

                    <div class="p-5 space-y-4 text-sm">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-n-500 mb-1">Materi / Topik Pembelajaran</div>
                            <div class="rounded-[10px] bg-n-50 border border-n-200 px-3.5 py-2.5 font-medium text-n-900">
                                {{ $j->topic ?: '— (Tidak diisi)' }}
                            </div>
                        </div>

                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-n-500 mb-1">Uraian Kegiatan</div>
                            <div class="rounded-[10px] bg-n-50 border border-n-200 px-3.5 py-2.5 text-n-800 whitespace-pre-line leading-relaxed">{{ $j->activity ?: '—' }}</div>
                        </div>

                        @if ($j->method || $j->objective || $j->resources || $j->notes)
                            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1 text-xs">
                                @if ($j->method)
                                    <div class="rounded-lg border border-n-200 p-3">
                                        <dt class="font-semibold text-n-500">Metode</dt>
                                        <dd class="mt-0.5 text-n-800">{{ $j->method }}</dd>
                                    </div>
                                @endif
                                @if ($j->resources)
                                    <div class="rounded-lg border border-n-200 p-3">
                                        <dt class="font-semibold text-n-500">Media / Sumber</dt>
                                        <dd class="mt-0.5 text-n-800">{{ $j->resources }}</dd>
                                    </div>
                                @endif
                                @if ($j->objective)
                                    <div class="rounded-lg border border-n-200 p-3 sm:col-span-2">
                                        <dt class="font-semibold text-n-500">Tujuan Pembelajaran</dt>
                                        <dd class="mt-0.5 text-n-800">{{ $j->objective }}</dd>
                                    </div>
                                @endif
                                @if ($j->notes)
                                    <div class="rounded-lg border border-n-200 p-3 sm:col-span-2">
                                        <dt class="font-semibold text-n-500">Catatan Tambahan</dt>
                                        <dd class="mt-0.5 text-n-800">{{ $j->notes }}</dd>
                                    </div>
                                @endif
                            </dl>
                        @endif

                        @if ($j->validation_note)
                            <x-alert variant="{{ $j->status === 'returned' ? 'warn' : 'ok' }}" title="Catatan Validasi Sebelumnya">
                                {{ $j->validation_note }}
                            </x-alert>
                        @endif
                    </div>

                    <div class="px-5 py-4 border-t border-n-200 bg-n-50 flex flex-wrap items-center justify-between gap-3">
                        <x-button variant="secondary" size="sm" :href="route('journals.show', $j)" icon="eye">
                            Pantau Detail Lengkap
                        </x-button>

                        @if ($j->status === 'signed')
                            <div class="flex flex-wrap items-center gap-2.5">
                                <x-button type="button" variant="danger-outline" icon="uturn"
                                    onclick="openConfirmModal({
                                        formId: 'return-form-{{ $j->id }}',
                                        title: 'Kembalikan Jurnal ke Guru',
                                        summary: '{{ $j->classGroup->name }} — {{ $j->subject->name }} ({{ $j->teacher?->name }})',
                                        message: 'Guru akan menerima catatan perbaikan Anda dan harus mengesahkan ulang jurnalnya.',
                                        submitLabel: 'Kembalikan untuk Revisi',
                                        variant: 'danger',
                                        showNote: true,
                                        requireNote: true,
                                        noteFieldName: 'validation_note',
                                        noteLabel: 'Catatan Revisi',
                                        notePlaceholder: 'Contoh: Lengkapi uraian langkah praktik atau penugasan pada jurnal...'
                                    })">
                                    Kembalikan…
                                </x-button>

                                <x-button type="button" variant="success" icon="shield-check"
                                    onclick="openConfirmModal({
                                        formId: 'validate-form-{{ $j->id }}',
                                        title: 'Validasi & Kunci Jurnal',
                                        summary: '{{ $j->classGroup->name }} — {{ $j->subject->name }} ({{ $j->teacher?->name }})',
                                        message: 'Jurnal akan divalidasi sebagai bukti pelaksanaan pembelajaran resmi dan dikunci permanen.',
                                        submitLabel: 'Ya, Validasi Jurnal',
                                        variant: 'ok',
                                        showNote: true,
                                        requireNote: false,
                                        noteFieldName: 'validation_note',
                                        noteLabel: 'Catatan Validasi (Opsional)'
                                    })">
                                    Validasi…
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
            <form id="validate-form-{{ $j->id }}" method="POST" action="{{ route('journals.validate', $j) }}" class="hidden">
                @csrf
                <input type="hidden" name="decision" value="validate">
                <input type="hidden" name="validation_note" value="">
            </form>
            <form id="return-form-{{ $j->id }}" method="POST" action="{{ route('journals.validate', $j) }}" class="hidden">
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
                    el.classList.toggle('bg-brand-50/70', selected);
                    el.classList.toggle('border-brand-500', selected);
                    el.classList.toggle('ring-1', selected);
                    el.classList.toggle('ring-brand-500', selected);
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

                if (e.key === 'j' || e.key === 'J') {
                    e.preventDefault();
                    selectIndex(Math.min(activeIdx + 1, items.length - 1));
                    items[activeIdx]?.scrollIntoView({ block: 'nearest' });
                } else if (e.key === 'k' || e.key === 'K') {
                    e.preventDefault();
                    selectIndex(Math.max(activeIdx - 1, 0));
                    items[activeIdx]?.scrollIntoView({ block: 'nearest' });
                }
            });
        })();
    </script>
@endif
@endsection
