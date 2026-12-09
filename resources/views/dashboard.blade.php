@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $user = auth()->user();
    $isAdmin = $user->hasRole('admin');
    $isGuru = $user->hasRole('guru');
    $returnedJournals = $myTodaySchedules->filter(fn ($s) => $s->todayJournal && $s->todayJournal->status === 'returned');
    $filledMineCount = $myTodaySchedules->filter(fn ($s) => $s->todayJournal !== null)->count();
    $totalMineCount = $myTodaySchedules->count();
@endphp

<x-page-header
    title="{{ $isGuru && ! $isMonitor && ! $isAdmin ? 'Beranda Mengajar' : 'Dashboard Arsip Jurnal Pembelajaran' }}"
    subtitle="Selamat bertugas, {{ $user->name }}. {{ $kpi['semester'] ? $kpi['semester']->academicYear->name . ' · Semester ' . $kpi['semester']->name : 'Semester aktif belum ditetapkan' }}">
    <x-slot:badge>
        @if (! $kpi['is_effective_day'])
            <x-status-badge tone="warn" icon="calendar">
                {{ $kpi['holiday'] ? 'Hari ' . ucfirst($kpi['holiday']->type) . ($kpi['holiday']->note ? ': ' . $kpi['holiday']->note : '') : 'Akhir Pekan' }}
            </x-status-badge>
        @endif
    </x-slot:badge>

    <x-slot:actions>
        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
            <label for="dashboard-date" class="sr-only">Pilih tanggal</label>
            <x-input id="dashboard-date" type="date" name="date" value="{{ $selectedDate->toDateString() }}" class="!w-auto" />
            <x-button type="submit" variant="secondary" icon="calendar">Tampilkan</x-button>
        </form>
        @if ($isGuru && $user->teacher)
            <x-button variant="primary" :href="route('journals.create', ['date' => $selectedDate->toDateString()])" icon="plus" class="hidden md:inline-flex">
                Buat Jurnal
            </x-button>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- Banner Pengembalian untuk Guru --}}
@if ($returnedJournals->isNotEmpty())
    <x-alert variant="warn" title="{{ $returnedJournals->count() }} Jurnal Perlu Direvisi" class="mb-5">
        Terdapat jurnal pembelajaran yang dikembalikan oleh Waka Kurikulum / Kepala Sekolah. Silakan lengkapi catatan perbaikan dan sahkan ulang.
        <x-slot:action>
            <x-button variant="warn" size="sm" :href="route('journals.show', $returnedJournals->first()->todayJournal)">
                Revisi Sekarang
            </x-button>
        </x-slot:action>
    </x-alert>
@endif

{{-- Bagian Utama Guru: Jadwal Mengajar Saya --}}
@if ($isGuru && $user->teacher)
    <x-card title="Jadwal Mengajar Saya" subtitle="{{ $selectedDate->translatedFormat('l, d F Y') }} · {{ $filledMineCount }} dari {{ $totalMineCount }} jadwal terisi" :padding="false" class="mb-6">
        <x-slot:headerAction>
            @if ($totalMineCount > 0)
                <span class="rounded-full bg-brand-50 border border-brand-100 px-3 py-1 text-xs font-semibold text-brand-800 num-tabular">
                    {{ $filledMineCount }}/{{ $totalMineCount }} Terisi
                </span>
            @endif
        </x-slot:headerAction>

        @if ($myTodaySchedules->isEmpty())
            <x-empty-state
                icon="calendar"
                title="{{ $kpi['is_effective_day'] ? 'Tidak ada jadwal blok reguler pada tanggal ini' : 'Hari Non-Efektif / Akhir Pekan' }}"
                description="{{ $kpi['is_effective_day'] ? 'Jika Anda mengajar kelas pengganti atau kelas tambahan di luar jadwal blok, buat jurnal mandiri baru.' : 'Hari libur atau akhir pekan tidak dihitung dalam target pengisian jurnal harian.' }}">
                @if ($kpi['is_effective_day'])
                    <x-button variant="primary" :href="route('journals.create', ['date' => $selectedDate->toDateString()])" icon="plus">
                        Buat Jurnal Mandiri
                    </x-button>
                @endif
            </x-empty-state>
        @else
            {{-- Mobile-First Cards --}}
            <div class="divide-y divide-n-200 md:hidden">
                @foreach ($myTodaySchedules as $sch)
                    @php
                        $j = $sch->todayJournal;
                        $ctaHref = $j
                            ? route('journals.show', $j)
                            : route('journals.edit', ['schedule' => $sch->id, 'date' => $selectedDate->toDateString()]);
                        $ctaLabel = ! $j
                            ? 'Isi Jurnal'
                            : ($j->status === 'draft' ? 'Lanjutkan' : ($j->status === 'returned' ? 'Revisi Jurnal' : 'Lihat Jurnal'));
                        $ctaVariant = ! $j
                            ? 'primary'
                            : ($j->status === 'draft' ? 'secondary' : ($j->status === 'returned' ? 'warn' : 'ghost'));
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="space-y-0.5 min-w-0">
                                <div class="text-xs font-semibold text-brand-700 num-tabular">
                                    {{ $sch->periodLabel() }} &bull; {{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }}
                                </div>
                                <div class="text-base font-bold text-n-900 truncate">
                                    {{ $sch->classGroup->name }} &bull; {{ $sch->subject->name }}
                                </div>
                                <div class="text-xs text-n-500">
                                    {{ $sch->classGroup->program->code }} &bull; Ruang: {{ $sch->room ?: 'Belum ditentukan' }}
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <x-journal-status :status="$j?->status" />
                            @if ($j)
                                <x-session-status :status="$j->session_status" :reason="$j->absence_reason" />
                            @endif
                        </div>

                        <x-button :variant="$ctaVariant" :href="$ctaHref" class="w-full" icon="{{ ! $j ? 'plus' : ($j->status === 'returned' ? 'uturn' : ($j->status === 'draft' ? 'pencil' : 'eye')) }}">
                            {{ $ctaLabel }}
                        </x-button>
                    </div>
                @endforeach
            </div>

            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-n-200 text-sm text-left">
                    <thead class="bg-n-50 text-xs font-semibold uppercase tracking-wide text-n-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">Jam / Waktu</th>
                            <th scope="col" class="px-5 py-3">Rombel / Jurusan</th>
                            <th scope="col" class="px-5 py-3">Mata Pelajaran</th>
                            <th scope="col" class="px-5 py-3">Ruang</th>
                            <th scope="col" class="px-5 py-3">Status Jurnal</th>
                            <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-n-200">
                        @foreach ($myTodaySchedules as $sch)
                            @php
                                $j = $sch->todayJournal;
                                $ctaHref = $j
                                    ? route('journals.show', $j)
                                    : route('journals.edit', ['schedule' => $sch->id, 'date' => $selectedDate->toDateString()]);
                                $ctaLabel = ! $j
                                    ? 'Isi Jurnal'
                                    : ($j->status === 'draft' ? 'Lanjutkan' : ($j->status === 'returned' ? 'Revisi' : 'Lihat'));
                                $ctaVariant = ! $j
                                    ? 'primary'
                                    : ($j->status === 'draft' ? 'secondary' : ($j->status === 'returned' ? 'warn' : 'ghost'));
                            @endphp
                            <tr class="hover:bg-n-50/70 transition-colors">
                                <td class="px-5 py-3.5 num-tabular">
                                    <div class="font-semibold text-n-900">{{ $sch->periodLabel() }}</div>
                                    <div class="text-xs text-n-500">{{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-n-900">{{ $sch->classGroup->name }}</div>
                                    <div class="text-xs text-n-500">{{ $sch->classGroup->program->code }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-n-800">{{ $sch->subject->name }}</td>
                                <td class="px-5 py-3.5 text-n-600">{{ $sch->room ?: '—' }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-journal-status :status="$j?->status" />
                                        @if ($j)
                                            <x-session-status :status="$j->session_status" :reason="$j->absence_reason" />
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <x-button :variant="$ctaVariant" size="sm" :href="$ctaHref">
                                        {{ $ctaLabel }}
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3.5 bg-n-50 border-t border-n-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-n-600">
                <span>Mengajar kelas pengganti atau di luar jadwal blok tetap?</span>
                <x-button variant="secondary" size="sm" :href="route('journals.create', ['date' => $selectedDate->toDateString()])" icon="plus">
                    Buat Jurnal Mandiri
                </x-button>
            </div>
        @endif
    </x-card>
@endif

{{-- Dashboard Pimpinan (Waka Kurikulum / Kepsek) & Admin --}}
@if ($isMonitor || $isAdmin)
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-5">
        <x-stat-card
            label="1. Guru Sudah Mengajar"
            value="{{ $kpi['kpi_teacher_attendance']['percentage'] !== null ? $kpi['kpi_teacher_attendance']['percentage'] . '%' : '—' }}"
            meta="{{ $kpi['kpi_teacher_attendance']['present'] }} / {{ $kpi['kpi_teacher_attendance']['scheduled'] }} guru mengisi jurnal terlaksana/diganti"
            icon="users"
            tone="brand" />

        <x-stat-card
            label="2. Jurnal Terisi"
            value="{{ $kpi['kpi_journal_filled']['percentage'] !== null ? $kpi['kpi_journal_filled']['percentage'] . '%' : '—' }}"
            meta="{{ $kpi['kpi_journal_filled']['filled'] }} / {{ $kpi['kpi_journal_filled']['scheduled'] }} blok jadwal sudah ada jurnalnya"
            icon="book"
            tone="info" />

        <x-stat-card
            label="3. Ketersediaan Guru"
            value="{{ $kpi['kpi_teacher_availability']['percentage'] !== null ? $kpi['kpi_teacher_availability']['percentage'] . '%' : '—' }}"
            meta="{{ $kpi['kpi_teacher_availability']['assigned'] }} / {{ $kpi['kpi_teacher_availability']['total'] }} jadwal aktif memiliki pengampu"
            icon="check-circle"
            tone="ok" />

        <x-stat-card
            label="4. Jurnal Disahkan / Valid"
            value="{{ $kpi['kpi_journal_execution']['percentage'] !== null ? $kpi['kpi_journal_execution']['percentage'] . '%' : '—' }}"
            meta="{{ $kpi['kpi_journal_execution']['completed'] }} / {{ $kpi['kpi_journal_execution']['scheduled'] }} blok berstatus disahkan atau divalidasi"
            icon="shield-check"
            tone="ok" />
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
        <div class="bg-surface border border-n-200 rounded-[12px] p-4 shadow-[var(--shadow-card)]">
            <div class="text-xs font-medium text-n-500">Total Jurnal Hari Ini</div>
            <div class="mt-1 text-2xl font-bold text-n-900 num-tabular">{{ $kpi['journal_summary']['total'] }}</div>
        </div>
        <div class="bg-surface border border-n-200 rounded-[12px] p-4 shadow-[var(--shadow-card)]">
            <div class="text-xs font-medium text-n-500">Menunggu Validasi</div>
            <div class="mt-1 text-2xl font-bold text-brand-700 num-tabular">{{ $kpi['journal_summary']['waiting_validation'] }}</div>
        </div>
        <div class="bg-surface border border-n-200 rounded-[12px] p-4 shadow-[var(--shadow-card)]">
            <div class="text-xs font-medium text-n-500">Divalidasi</div>
            <div class="mt-1 text-2xl font-bold text-ok-700 num-tabular">{{ $kpi['journal_summary']['validated'] }}</div>
        </div>
        <div class="bg-surface border border-n-200 rounded-[12px] p-4 shadow-[var(--shadow-card)]">
            <div class="text-xs font-medium text-n-500">Guru Berhalangan</div>
            <div class="mt-1 text-2xl font-bold text-danger-700 num-tabular">{{ $kpi['journal_summary']['teacher_absent'] }}</div>
        </div>
    </div>

    @if ($isMonitor && ($pendingValidations > 0 || $pendingCorrections > 0))
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            @if ($pendingValidations > 0)
                <a href="{{ route('journals.validation') }}" class="group rounded-[14px] border border-brand-200 bg-brand-50 p-4 flex items-center justify-between gap-4 hover:bg-brand-100 transition-colors">
                    <div class="space-y-1">
                        <div class="text-xs font-bold uppercase tracking-wider text-brand-700">Antrean Validasi Jurnal</div>
                        <div class="text-lg font-bold text-brand-900 num-tabular">{{ $pendingValidations }} jurnal menunggu validasi</div>
                    </div>
                    <span class="inline-flex size-10 items-center justify-center rounded-full bg-surface text-brand-700 shadow-xs shrink-0">
                        <x-icon name="chev-right" class="size-5" />
                    </span>
                </a>
            @endif

            @role('waka_kurikulum')
                @if ($pendingCorrections > 0)
                    <a href="{{ route('corrections.index') }}" class="group rounded-[14px] border border-warn-100 bg-warn-50 p-4 flex items-center justify-between gap-4 hover:bg-warn-100 transition-colors">
                        <div class="space-y-1">
                            <div class="text-xs font-bold uppercase tracking-wider text-warn-800">Permintaan Koreksi</div>
                            <div class="text-lg font-bold text-warn-800 num-tabular">{{ $pendingCorrections }} pengajuan menunggu keputusan</div>
                        </div>
                        <span class="inline-flex size-10 items-center justify-center rounded-full bg-surface text-warn-800 shadow-xs shrink-0">
                            <x-icon name="chev-right" class="size-5" />
                        </span>
                    </a>
                @endif
            @endrole
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-card title="Jadwal Tanpa Guru ({{ $kpi['schedules_without_teacher']->count() }})" subtitle="Blok jadwal aktif yang belum memiliki guru pengampu." :padding="false">
            <x-slot:headerAction>
                @role('admin')
                    <x-button variant="secondary" size="sm" :href="route('admin.schedules.index', ['without_teacher' => 1])">
                        Kelola Jadwal
                    </x-button>
                @endrole
            </x-slot:headerAction>

            <div class="max-h-80 overflow-y-auto divide-y divide-n-200">
                @forelse ($kpi['schedules_without_teacher'] as $sch)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-sm text-n-900 truncate">{{ $sch->classGroup->name }} — {{ $sch->subject->name }}</div>
                            <div class="text-xs text-n-500 num-tabular">{{ $sch->dayName() }}, {{ $sch->periodLabel() }} ({{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }})</div>
                        </div>
                        <x-status-badge tone="danger" icon="warn">Tanpa Guru</x-status-badge>
                    </div>
                @empty
                    <x-empty-state icon="check-circle" title="Semua jadwal memiliki pengampu" description="Tidak ada blok jadwal aktif yang kosong pengampu saat ini." />
                @endforelse
            </div>
        </x-card>

        <x-card title="Jurnal Belum Diisi ({{ $kpi['unfilled_journals']->count() }})" subtitle="Jadwal pada tanggal terpilih yang belum tercatat jurnalnya." :padding="false">
            <x-slot:headerAction>
                @if ($isMonitor)
                    <x-button variant="secondary" size="sm" :href="route('monitoring.teachers')">
                        Kinerja Guru
                    </x-button>
                @endif
            </x-slot:headerAction>

            <div class="max-h-80 overflow-y-auto divide-y divide-n-200">
                @forelse ($kpi['unfilled_journals'] as $sch)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-sm text-n-900 truncate">{{ $sch->classGroup->name }} ({{ $sch->classGroup->program->code }}) — {{ $sch->subject->name }}</div>
                            <div class="text-xs text-n-500">{{ $sch->periodLabel() }} &bull; {{ $sch->teacher?->name ?? 'Tanpa Guru' }}</div>
                        </div>
                        <x-journal-status :status="null" />
                    </div>
                @empty
                    <x-empty-state icon="check-circle" title="Semua jadwal sudah terisi" description="Tidak ada jurnal yang tertunda pada tanggal terpilih." />
                @endforelse
            </div>
        </x-card>
    </div>
@endif
@endsection
