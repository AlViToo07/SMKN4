@extends('layouts.app')

@section('title', 'Jurnal Pembelajaran Guru')

@section('content')
@php
    $actionItems = $isTeacher
        ? $schedules->filter(fn ($s) => $s->todayJournal === null || $s->todayJournal->status === 'returned')
        : collect();
    $unfilledCount = $schedules->filter(fn ($s) => $s->todayJournal === null)->count();
@endphp

<x-page-header
    title="Jurnal Pembelajaran Guru"
    breadcrumb="Jurnal Pembelajaran"
    subtitle="{{ $isTeacher ? 'Buat jurnal baru atau lengkapi jurnal dari jadwal blok pada tanggal terpilih.' : 'Mode pemantauan jurnal pembelajaran (Waka Kurikulum dan Kepala Sekolah memantau serta memvalidasi jurnal).' }}">
    <x-slot:actions>
        @if ($isTeacher)
            <x-button variant="primary" :href="route('journals.create', ['date' => $date->toDateString()])" icon="plus">
                Buat Jurnal Baru
            </x-button>
        @endif
        @if ($canMonitorAll)
            <x-button variant="success" :href="route('journals.validation')" icon="check-double">
                Antrean Validasi
            </x-button>
        @endif
    </x-slot:actions>
</x-page-header>

@hasanyrole('guru|waka_kurikulum|kepsek')
    <div class="mb-5">
        <x-tabs :items="[
            ['key' => 'reguler', 'label' => 'Pelajaran & Perwalian', 'href' => route('journals.index', ['date' => $date->toDateString()])],
            ['key' => 'kokurikuler', 'label' => 'Kegiatan Kokurikuler', 'href' => route('cocurricular.index')],
        ]" active="reguler" />
    </div>
@endhasanyrole

<x-filter-bar>
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <form method="GET" action="{{ route('journals.index') }}" class="flex flex-wrap items-center gap-2.5">
            @if ($canMonitorAll)
                <label for="scope-select" class="sr-only">Cakupan jadwal</label>
                <x-select id="scope-select" name="scope" class="!w-auto">
                    <option value="all" @selected($scope === 'all')>Semua Jadwal</option>
                    @if ($isTeacher)
                        <option value="mine" @selected($scope === 'mine')>Jadwal Saya</option>
                    @endif
                </x-select>
            @endif
            <label for="journal-filter-date" class="sr-only">Tanggal jadwal</label>
            <x-input id="journal-filter-date" type="date" name="date" value="{{ $date->toDateString() }}" class="!w-auto" />
            <x-button type="submit" variant="secondary" icon="calendar">Tampilkan</x-button>
        </form>

        @if ($isEffectiveDay && $schedules->isNotEmpty())
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter status cepat">
                <button type="button" data-status-filter="all" class="min-h-10 rounded-full px-3 py-1.5 text-sm font-semibold bg-brand-700 text-white cursor-pointer transition-colors whitespace-nowrap">
                    Semua ({{ $schedules->count() }})
                </button>
                <button type="button" data-status-filter="empty" class="min-h-10 rounded-full px-3 py-1.5 text-sm font-semibold bg-n-100 text-n-800 hover:bg-n-200 cursor-pointer transition-colors whitespace-nowrap">
                    Belum Diisi ({{ $unfilledCount }})
                </button>
                <button type="button" data-status-filter="draft" class="min-h-10 rounded-full px-3 py-1.5 text-sm font-semibold bg-n-100 text-n-800 hover:bg-n-200 cursor-pointer transition-colors whitespace-nowrap">
                    Draf
                </button>
                <button type="button" data-status-filter="returned" class="min-h-10 rounded-full px-3 py-1.5 text-sm font-semibold bg-n-100 text-n-800 hover:bg-n-200 cursor-pointer transition-colors whitespace-nowrap">
                    Dikembalikan
                </button>
                <button type="button" data-status-filter="signed" class="min-h-10 rounded-full px-3 py-1.5 text-sm font-semibold bg-n-100 text-n-800 hover:bg-n-200 cursor-pointer transition-colors whitespace-nowrap">
                    Disahkan
                </button>
                <button type="button" data-status-filter="validated" class="min-h-10 rounded-full px-3 py-1.5 text-sm font-semibold bg-n-100 text-n-800 hover:bg-n-200 cursor-pointer transition-colors whitespace-nowrap">
                    Divalidasi
                </button>
            </div>
        @endif
    </div>
</x-filter-bar>

@if (! $isEffectiveDay)
    <x-alert variant="warn" icon="calendar" title="Hari Non-Efektif / Akhir Pekan">
        Tanggal <strong>{{ $date->translatedFormat('d M Y') }}</strong> bukan hari efektif KBM ({{ $holiday ? ucfirst($holiday->type) . ($holiday->note ? ': ' . $holiday->note : '') : 'Akhir Pekan' }}).
    </x-alert>
@else
    {{-- Sorotan Jadwal Belum Diisi / Perlu Revisi --}}
    @if ($isTeacher && $actionItems->isNotEmpty())
        <x-alert variant="brand" icon="clock" title="{{ $actionItems->count() }} Jadwal Belum Diisi atau Perlu Tindakan" class="mb-6">
            Segera lengkapi dan sahkan jurnal untuk jadwal berikut pada tanggal {{ $date->translatedFormat('d M Y') }}:
            <div class="mt-2.5 flex flex-wrap gap-2">
                @foreach ($actionItems as $item)
                    @php($itemJournal = $item->todayJournal)
                    <a href="{{ $itemJournal ? route('journals.show', $itemJournal) : route('journals.edit', ['schedule' => $item->id, 'date' => $date->toDateString()]) }}"
                        class="min-h-11 inline-flex items-center gap-2 rounded-full bg-surface border border-brand-200 px-3.5 py-1.5 text-sm font-semibold text-brand-900 hover:bg-brand-100 transition-colors">
                        <span>{{ $item->classGroup->name }} ({{ $item->periodLabel() }})</span>
                        <span class="text-n-600">{{ $itemJournal?->status === 'returned' ? '· Revisi' : '· Belum diisi' }}</span>
                    </a>
                @endforeach
            </div>
        </x-alert>
    @endif

    {{-- Daftar Jadwal Blok Terjadwal --}}
    <x-card title="Jadwal Blok Terjadwal" subtitle="{{ $date->translatedFormat('l, d F Y') }}" :padding="false" class="mb-6">
        @if ($schedules->isEmpty())
            <x-empty-state icon="book" title="Tidak ada jadwal blok aktif pada tanggal ini" description="Anda tetap dapat mencatat pembelajaran di luar jadwal blok melalui tombol Buat Jurnal Baru." />
        @else
            {{-- Mobile Cards --}}
            <div class="divide-y divide-n-200 md:hidden">
                @foreach ($schedules as $sch)
                    @php($j = $sch->todayJournal)
                    @php($rowStatus = $j?->status ?? 'empty')
                    <div data-journal-row data-status="{{ $rowStatus }}" class="p-4 space-y-3.5">
                        <div class="space-y-1">
                            <div class="text-sm font-semibold text-brand-700 num-tabular">{{ $sch->periodLabel() }} ({{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }})</div>
                            <div class="text-lg font-bold text-n-900 flex flex-wrap items-center gap-2">
                                <span>{{ $sch->classGroup->name }} &bull; {{ $sch->subject->name }}</span>
                                @if ($sch->isPerwalian())
                                    <x-status-badge tone="info" icon="users">Perwalian</x-status-badge>
                                @endif
                            </div>
                            <div class="text-sm text-n-600">Pengampu: {{ $sch->teacher?->name ?? 'Belum Ada Guru' }}</div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <x-journal-status :status="$j?->status" />
                            @if ($j)
                                <x-session-status :status="$j->session_status" :reason="$j->absence_reason" />
                            @elseif (! $sch->teacher)
                                <x-status-badge tone="danger" icon="warn">Tanpa Guru</x-status-badge>
                            @endif
                        </div>

                        @if ($j)
                            @php($canOwnerEdit = $isTeacher && $j->isEditable() && ($j->teacher_id === auth()->user()->teacher?->id || $sch->teacher_id === auth()->user()->teacher?->id))
                            <x-button :variant="$canOwnerEdit ? ($j->status === 'returned' ? 'warn' : 'secondary') : ($canMonitorAll && $j->status === 'signed' ? 'success' : 'ghost')" :href="route('journals.show', $j)" class="w-full">
                                {{ $canOwnerEdit ? ($j->status === 'returned' ? 'Revisi Jurnal' : 'Lanjutkan Draf') : ($canMonitorAll && $j->status === 'signed' ? 'Pantau & Validasi' : 'Lihat Detail') }}
                            </x-button>
                        @elseif ($isTeacher)
                            <x-button variant="primary" :href="route('journals.edit', ['schedule' => $sch->id, 'date' => $date->toDateString()])" class="w-full" icon="plus">
                                Isi Jurnal
                            </x-button>
                        @else
                            <div class="text-sm text-n-600 font-medium">Menunggu pengisian oleh guru.</div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-n-200 text-[0.9375rem] leading-[1.5] text-left">
                    <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Jam &amp; Waktu</th>
                            <th scope="col" class="px-5 py-3.5">Rombel</th>
                            <th scope="col" class="px-5 py-3.5">Mata Pelajaran</th>
                            <th scope="col" class="px-5 py-3.5">Guru Jadwal</th>
                            <th scope="col" class="px-5 py-3.5">Status Sesi</th>
                            <th scope="col" class="px-5 py-3.5">Status Jurnal</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-n-200">
                        @foreach ($schedules as $sch)
                            @php($j = $sch->todayJournal)
                            @php($rowStatus = $j?->status ?? 'empty')
                            <tr data-journal-row data-status="{{ $rowStatus }}" class="hover:bg-brand-50/40 transition-colors duration-150">
                                <td class="px-5 py-4 num-tabular">
                                    <div class="font-semibold text-n-900">{{ $sch->periodLabel() }}</div>
                                    <div class="text-sm text-n-600">{{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }}</div>
                                </td>
                                <td class="px-5 py-4 font-semibold text-n-900">{{ $sch->classGroup->name }}</td>
                                <td class="px-5 py-4 text-n-900 font-medium">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span>{{ $sch->subject->name }}</span>
                                        @if ($sch->isPerwalian())
                                            <x-status-badge tone="info" icon="users">Perwalian</x-status-badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($sch->teacher)
                                        <span class="text-n-800">{{ $sch->teacher->name }}</span>
                                    @else
                                        <x-status-badge tone="danger" icon="warn">Tanpa Guru</x-status-badge>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if ($j)
                                        <x-session-status :status="$j->session_status" :reason="$j->absence_reason" />
                                    @else
                                        <span class="text-sm text-n-500">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <x-journal-status :status="$j?->status" />
                                </td>
                                <td class="px-5 py-4 text-right">
                                    @if ($j)
                                        @php($canOwnerEdit = $isTeacher && $j->isEditable() && ($j->teacher_id === auth()->user()->teacher?->id || $sch->teacher_id === auth()->user()->teacher?->id))
                                        <x-button size="sm" :variant="$canOwnerEdit ? ($j->status === 'returned' ? 'warn' : 'secondary') : ($canMonitorAll && $j->status === 'signed' ? 'success' : 'ghost')" :href="route('journals.show', $j)">
                                            {{ $canOwnerEdit ? ($j->status === 'returned' ? 'Revisi Jurnal' : 'Edit Draf') : ($canMonitorAll && $j->status === 'signed' ? 'Pantau & Validasi' : 'Pantau / Lihat') }}
                                        </x-button>
                                    @elseif ($isTeacher)
                                        <x-button size="sm" variant="primary" :href="route('journals.edit', ['schedule' => $sch->id, 'date' => $date->toDateString()])">
                                            Isi Jurnal
                                        </x-button>
                                    @else
                                        <span class="text-sm text-n-600">Menunggu Guru</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    {{-- Jurnal Mandiri / Di Luar Jadwal Tetap --}}
    @if ($standaloneJournals->isNotEmpty())
        <x-card title="Jurnal Mandiri / Di Luar Jadwal Tetap" subtitle="Jurnal pembelajaran tambahan atau pengganti pada tanggal terpilih." :padding="false">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-n-200 text-[0.9375rem] leading-[1.5] text-left">
                    <thead class="bg-n-50 text-sm font-semibold text-n-700">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Jam &amp; Waktu</th>
                            <th scope="col" class="px-5 py-3.5">Rombel</th>
                            <th scope="col" class="px-5 py-3.5">Mata Pelajaran</th>
                            <th scope="col" class="px-5 py-3.5">Guru Pelaksana</th>
                            <th scope="col" class="px-5 py-3.5">Status Jurnal</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-n-200">
                        @foreach ($standaloneJournals as $j)
                            @php($canOwnerEdit = $isTeacher && $j->isEditable() && $j->teacher_id === auth()->user()->teacher?->id)
                            <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                                <td class="px-5 py-4 num-tabular">
                                    <div class="font-semibold text-n-900">Jam ke-{{ $j->period_start }}–{{ $j->period_end }}</div>
                                    <div class="text-sm text-n-600">{{ substr($j->starts_at, 0, 5) }}–{{ substr($j->ends_at, 0, 5) }}</div>
                                </td>
                                <td class="px-5 py-4 font-semibold text-n-900">{{ $j->classGroup->name }}</td>
                                <td class="px-5 py-4 text-n-900">{{ $j->subject->name }}</td>
                                <td class="px-5 py-4 text-n-800">{{ $j->teacher?->name ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    <x-journal-status :status="$j->status" />
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <x-button size="sm" :variant="$canOwnerEdit ? 'secondary' : ($canMonitorAll && $j->status === 'signed' ? 'success' : 'ghost')" :href="route('journals.show', $j)">
                                        {{ $canOwnerEdit ? ($j->status === 'returned' ? 'Revisi Jurnal' : 'Edit Jurnal') : ($canMonitorAll && $j->status === 'signed' ? 'Pantau & Validasi' : 'Pantau / Lihat') }}
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
@endif

<script>
    (function () {
        const buttons = document.querySelectorAll('[data-status-filter]');
        const rows = document.querySelectorAll('[data-journal-row]');
        if (!buttons.length) return;

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const status = btn.getAttribute('data-status-filter');
                buttons.forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('bg-brand-700', active);
                    b.classList.toggle('text-white', active);
                    b.classList.toggle('bg-n-100', !active);
                    b.classList.toggle('text-n-800', !active);
                });
                rows.forEach((row) => {
                    const match = status === 'all' || row.getAttribute('data-status') === status;
                    row.classList.toggle('hidden', !match);
                });
            });
        });
    })();
</script>
@endsection
