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
    title="{{ $isGuru && ! $isMonitor && ! $isAdmin ? 'Beranda Mengajar Hari Ini' : 'Dashboard Arsip Jurnal Pembelajaran' }}"
    subtitle="Selamat bertugas, {{ $user->name }}. {{ $kpi['semester'] ? $kpi['semester']->academicYear->name . ' · Semester ' . $kpi['semester']->name : 'Semester aktif belum ditetapkan' }}">
    <x-slot:badge>
        @if (! $kpi['is_effective_day'])
            <x-status-badge tone="warn" icon="calendar">
                {{ $kpi['holiday'] ? 'Hari ' . ucfirst($kpi['holiday']->type) . ($kpi['holiday']->note ? ': ' . $kpi['holiday']->note : '') : 'Akhir Pekan' }}
            </x-status-badge>
        @endif
    </x-slot:badge>

    <x-slot:actions>
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2.5">
            <label for="dashboard-date" class="sr-only">Pilih tanggal</label>
            <x-input id="dashboard-date" type="date" name="date" value="{{ $selectedDate->toDateString() }}" class="!w-auto" />
            <x-button type="submit" variant="secondary" icon="calendar">Tampilkan</x-button>
        </form>
        @if ($isGuru && $user->teacher)
            <x-button variant="primary" :href="route('journals.create', ['date' => $selectedDate->toDateString()])" icon="plus" class="hidden md:inline-flex">
                Buat Jurnal Baru
            </x-button>
        @endif
    </x-slot:actions>
</x-page-header>

@if ($isAdmin && ($perwalianNeedsReviewCount ?? 0) > 0)
    <x-alert variant="warn" icon="warn" title="{{ $perwalianNeedsReviewCount }} Jadwal Perwalian Pengganti Perlu Ditinjau" class="mb-6">
        Pelajaran yang digantikan pada salah satu jadwal Perwalian telah dinonaktifkan/dihapus. Silakan periksa halaman Jadwal Blok.
        <x-slot:action>
            <x-button variant="warn" size="sm" :href="route('admin.schedules.index', ['kind' => 'perwalian'])">
                Tinjau Jadwal Perwalian
            </x-button>
        </x-slot:action>
    </x-alert>
@endif

{{-- Banner Pengembalian untuk Guru --}}
@if ($returnedJournals->isNotEmpty())
    <x-alert variant="warn" title="{{ $returnedJournals->count() }} Jurnal Perlu Direvisi" class="mb-6">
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
                <span class="rounded-full bg-brand-50 border border-brand-200 px-3.5 py-1 text-sm font-semibold text-brand-900 num-tabular">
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
            {{-- Mobile-First Cards (Target sentuh >= 48px, teks lega) --}}
            <div class="divide-y divide-n-200 md:hidden">
                @foreach ($myTodaySchedules as $sch)
                    @php
                        $j = $sch->todayJournal;
                        $ctaHref = $j
                            ? route('journals.show', $j)
                            : route('journals.edit', ['schedule' => $sch->id, 'date' => $selectedDate->toDateString()]);
                        $ctaLabel = ! $j
                            ? 'Isi Jurnal Sekarang'
                            : ($j->status === 'draft' ? 'Lanjutkan Draf' : ($j->status === 'returned' ? 'Revisi Jurnal' : 'Lihat Jurnal'));
                        $ctaVariant = ! $j
                            ? 'primary'
                            : ($j->status === 'draft' ? 'secondary' : ($j->status === 'returned' ? 'warn' : 'ghost'));
                        $accentBorder = match ($j?->status) {
                            'validated' => 'border-l-4 border-l-ok-700',
                            'signed' => 'border-l-4 border-l-brand-600',
                            'returned' => 'border-l-4 border-l-warn-600 bg-warn-50/35',
                            'draft' => 'border-l-4 border-l-n-500',
                            default => 'border-l-4 border-l-n-300',
                        };
                    @endphp
                    <div class="p-4 space-y-3.5 card-interactive {{ $accentBorder }}">
                        <div class="space-y-1">
                            <div class="text-sm font-semibold text-brand-700 num-tabular">
                                {{ $sch->periodLabel() }} &bull; {{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }}
                            </div>
                            <div class="text-lg font-bold text-n-900 leading-snug flex flex-wrap items-center gap-2">
                                <span>{{ $sch->classGroup->name }} &bull; {{ $sch->subject->name }}</span>
                                @if ($sch->isPerwalian())
                                    <x-status-badge tone="info" icon="users">Perwalian</x-status-badge>
                                @endif
                            </div>
                            <div class="text-sm text-n-600">
                                Jurusan {{ $sch->classGroup->program->code }} &bull; Ruang: {{ $sch->room ?: 'Belum ditentukan' }}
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

                @foreach (($replacedTodaySchedules ?? collect()) as $rSch)
                    <div class="p-4 space-y-2.5 bg-n-100/70 text-n-600">
                        <div class="text-sm font-semibold text-n-600 num-tabular">
                            {{ $rSch->periodLabel() }} &bull; {{ substr($rSch->starts_at, 0, 5) }}–{{ substr($rSch->ends_at, 0, 5) }}
                        </div>
                        <div class="text-base font-bold text-n-700">
                            {{ $rSch->classGroup->name }} &bull; {{ $rSch->subject->name }}
                        </div>
                        <x-status-badge tone="neutral" icon="swap">Digantikan Perwalian</x-status-badge>
                    </div>
                @endforeach
            </div>

            {{-- Desktop Table (>= 15px, row hover lembut) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-n-200 text-[0.9375rem] leading-[1.5] text-left">
                    <thead class="bg-n-50 text-sm font-semibold text-n-700">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Jam &amp; Waktu</th>
                            <th scope="col" class="px-5 py-3.5">Rombel / Jurusan</th>
                            <th scope="col" class="px-5 py-3.5">Mata Pelajaran</th>
                            <th scope="col" class="px-5 py-3.5">Ruang</th>
                            <th scope="col" class="px-5 py-3.5">Status Jurnal</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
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
                                    : ($j->status === 'draft' ? 'Lanjutkan Draf' : ($j->status === 'returned' ? 'Revisi Jurnal' : 'Lihat Jurnal'));
                                $ctaVariant = ! $j
                                    ? 'primary'
                                    : ($j->status === 'draft' ? 'secondary' : ($j->status === 'returned' ? 'warn' : 'ghost'));
                            @endphp
                            <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                                <td class="px-5 py-4 num-tabular">
                                    <div class="font-semibold text-n-900">{{ $sch->periodLabel() }}</div>
                                    <div class="text-sm text-n-600">{{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-n-900">{{ $sch->classGroup->name }}</div>
                                    <div class="text-sm text-n-600">{{ $sch->classGroup->program->code }}</div>
                                </td>
                                <td class="px-5 py-4 text-n-900 font-medium">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span>{{ $sch->subject->name }}</span>
                                        @if ($sch->isPerwalian())
                                            <x-status-badge tone="info" icon="users">Perwalian</x-status-badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-n-700">{{ $sch->room ?: '—' }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-journal-status :status="$j?->status" />
                                        @if ($j)
                                            <x-session-status :status="$j->session_status" :reason="$j->absence_reason" />
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <x-button :variant="$ctaVariant" size="sm" :href="$ctaHref">
                                        {{ $ctaLabel }}
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                        @foreach (($replacedTodaySchedules ?? collect()) as $rSch)
                            <tr class="bg-n-100/75 text-n-600">
                                <td class="px-5 py-4 num-tabular">
                                    <div class="font-semibold">{{ $rSch->periodLabel() }}</div>
                                    <div class="text-sm">{{ substr($rSch->starts_at, 0, 5) }}–{{ substr($rSch->ends_at, 0, 5) }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-semibold">{{ $rSch->classGroup->name }}</div>
                                    <div class="text-sm">{{ $rSch->classGroup->program->code }}</div>
                                </td>
                                <td class="px-5 py-4">{{ $rSch->subject->name }}</td>
                                <td class="px-5 py-4">{{ $rSch->room ?: '—' }}</td>
                                <td class="px-5 py-4">
                                    <x-status-badge tone="neutral" icon="swap">Digantikan Perwalian</x-status-badge>
                                </td>
                                <td class="px-5 py-4 text-right text-sm font-medium">Tidak perlu diisi</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-4 bg-n-50 border-t border-n-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm text-n-700">
                <span>Mengajar kelas pengganti atau di luar jadwal blok tetap?</span>
                <x-button variant="secondary" size="sm" :href="route('journals.create', ['date' => $selectedDate->toDateString()])" icon="plus">
                    Buat Jurnal Mandiri
                </x-button>
            </div>
        @endif
    </x-card>

    @if (($myCocurricularJournals ?? collect())->isNotEmpty())
        <x-card title="Jurnal Kokurikuler Saya ({{ $myCocurricularJournals->count() }})" subtitle="{{ $selectedDate->translatedFormat('l, d F Y') }}" :padding="false" class="mb-6">
            <x-slot:headerAction>
                <x-button variant="secondary" size="sm" :href="route('cocurricular.create')" icon="plus">Buat Baru</x-button>
            </x-slot:headerAction>
            <div class="divide-y divide-n-200">
                @foreach ($myCocurricularJournals as $cj)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-n-50/70">
                        <div class="space-y-1">
                            <div class="text-sm font-semibold text-brand-700 num-tabular">
                                {{ substr((string) $cj->starts_at, 0, 5) }}–{{ substr((string) $cj->ends_at, 0, 5) }} · {{ $cj->location ?: (\App\Models\CocurricularSession::MODES[$cj->mode] ?? $cj->mode) }}
                            </div>
                            <div class="text-base font-bold text-n-900">{{ $cj->title }}</div>
                            <div class="text-sm text-n-600">
                                {{ $cj->facilitatorRoleLabel() }} · Rombel: {{ implode(', ', $cj->class_group_names ?? []) ?: '—' }}
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <x-journal-status :status="$cj->status" />
                            <x-button size="sm" variant="secondary" :href="route('cocurricular.journals.show', $cj)">Buka Jurnal</x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif
@endif

{{-- Dashboard Pimpinan (Waka Kurikulum / Kepsek) & Admin --}}
@if ($isMonitor || $isAdmin)
    <div class="kpi-stagger grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-stat-card
            label="Guru Sudah Mengajar"
            value="{{ $kpi['kpi_teacher_attendance']['percentage'] !== null ? $kpi['kpi_teacher_attendance']['percentage'] . '%' : '—' }}"
            meta="{{ $kpi['kpi_teacher_attendance']['present'] }} / {{ $kpi['kpi_teacher_attendance']['scheduled'] }} guru mengisi terlaksana/diganti"
            icon="users"
            tone="brand" />

        <x-stat-card
            label="Jurnal Terisi"
            value="{{ $kpi['kpi_journal_filled']['percentage'] !== null ? $kpi['kpi_journal_filled']['percentage'] . '%' : '—' }}"
            meta="{{ $kpi['kpi_journal_filled']['filled'] }} / {{ $kpi['kpi_journal_filled']['scheduled'] }} blok jadwal sudah ada jurnalnya"
            icon="book"
            tone="info" />

        <x-stat-card
            label="Ketersediaan Guru"
            value="{{ $kpi['kpi_teacher_availability']['percentage'] !== null ? $kpi['kpi_teacher_availability']['percentage'] . '%' : '—' }}"
            meta="{{ $kpi['kpi_teacher_availability']['assigned'] }} / {{ $kpi['kpi_teacher_availability']['total'] }} jadwal aktif memiliki pengampu"
            icon="check-circle"
            tone="ok" />

        <x-stat-card
            label="Jurnal Disahkan / Valid"
            value="{{ $kpi['kpi_journal_execution']['percentage'] !== null ? $kpi['kpi_journal_execution']['percentage'] . '%' : '—' }}"
            meta="{{ $kpi['kpi_journal_execution']['completed'] }} / {{ $kpi['kpi_journal_execution']['scheduled'] }} blok berstatus disahkan atau divalidasi"
            icon="check-double"
            tone="ok" />
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
        <div class="bg-surface border border-n-200 rounded-[var(--radius-card)] p-4 shadow-[var(--shadow-card)] flex items-center justify-between gap-3">
            <div>
                <div class="font-display text-[2rem] font-bold text-n-900 num-tabular leading-tight">{{ $kpi['journal_summary']['total'] }}</div>
                <div class="mt-1 text-sm font-semibold text-n-700">Total Jurnal Hari Ini</div>
            </div>
            <span class="size-2.5 rounded-full bg-n-500 shrink-0" aria-hidden="true"></span>
        </div>
        <div class="bg-surface border border-n-200 rounded-[var(--radius-card)] p-4 shadow-[var(--shadow-card)] flex items-center justify-between gap-3">
            <div>
                <div class="font-display text-[2rem] font-bold text-brand-700 num-tabular leading-tight">{{ $kpi['journal_summary']['waiting_validation'] }}</div>
                <div class="mt-1 text-sm font-semibold text-n-700">Menunggu Validasi</div>
            </div>
            <span class="size-2.5 rounded-full bg-brand-500 shrink-0" aria-hidden="true"></span>
        </div>
        <div class="bg-surface border border-n-200 rounded-[var(--radius-card)] p-4 shadow-[var(--shadow-card)] flex items-center justify-between gap-3">
            <div>
                <div class="font-display text-[2rem] font-bold text-ok-700 num-tabular leading-tight">{{ $kpi['journal_summary']['validated'] }}</div>
                <div class="mt-1 text-sm font-semibold text-n-700">Divalidasi</div>
            </div>
            <span class="size-2.5 rounded-full bg-ok-700 shrink-0" aria-hidden="true"></span>
        </div>
        <div class="bg-surface border border-n-200 rounded-[var(--radius-card)] p-4 shadow-[var(--shadow-card)] flex items-center justify-between gap-3">
            <div>
                <div class="font-display text-[2rem] font-bold text-magenta-600 num-tabular leading-tight">{{ $kpi['journal_summary']['teacher_absent'] }}</div>
                <div class="mt-1 text-sm font-semibold text-n-700">Guru Berhalangan</div>
            </div>
            <span class="size-2.5 rounded-full bg-magenta-500 shrink-0" aria-hidden="true"></span>
        </div>
    </div>

    @if ($isMonitor && ($pendingValidations > 0 || $pendingCorrections > 0))
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            @if ($pendingValidations > 0)
                <a href="{{ route('journals.validation') }}" class="card-interactive rounded-[var(--radius-card)] border border-brand-200 bg-brand-50 p-5 flex items-center justify-between gap-4 hover:bg-brand-100">
                    <div class="space-y-1">
                        <div class="text-sm font-bold text-brand-800">Antrean Validasi Jurnal</div>
                        <div class="text-xl font-bold text-brand-900 num-tabular">{{ $pendingValidations }} jurnal menunggu validasi</div>
                    </div>
                    <span class="inline-flex size-11 items-center justify-center rounded-full bg-surface text-brand-800 shadow-[var(--shadow-card)] shrink-0">
                        <x-icon name="chev-right" class="size-5" />
                    </span>
                </a>
            @endif

            @role('waka_kurikulum')
                @if ($pendingCorrections > 0)
                    <a href="{{ route('corrections.index') }}" class="card-interactive rounded-[var(--radius-card)] border border-warn-600/30 bg-warn-50 p-5 flex items-center justify-between gap-4 hover:bg-warn-100">
                        <div class="space-y-1">
                            <div class="text-sm font-bold text-warn-800">Permintaan Koreksi</div>
                            <div class="text-xl font-bold text-warn-800 num-tabular">{{ $pendingCorrections }} pengajuan menunggu keputusan</div>
                        </div>
                        <span class="inline-flex size-11 items-center justify-center rounded-full bg-surface text-warn-800 shadow-[var(--shadow-card)] shrink-0">
                            <x-icon name="chev-right" class="size-5" />
                        </span>
                    </a>
                @endif
            @endrole
        </div>
    @endif

    @if ($isMonitor && ($cancelledActivityJournalsCount ?? 0) > 0)
        <x-alert variant="warn" icon="warn" title="{{ $cancelledActivityJournalsCount }} Jurnal 'Kelas Mengikuti Kegiatan' Perlu Ditinjau" class="mb-6">
            Terdapat jurnal pelajaran yang menautkan sesi kokurikuler yang kini berstatus dibatalkan.
        </x-alert>
    @endif

    @if ($isMonitor && ($perwalianSummary || $cocurricularSummary))
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            @if ($perwalianSummary)
                <x-card title="Ringkasan Perwalian ({{ $selectedDate->translatedFormat('d M Y') }})" subtitle="Terpisah dari perhitungan KPI 1–4 pelajaran reguler.">
                    <x-slot:headerAction>
                        <x-button variant="secondary" size="sm" :href="route('monitoring.perwalian', ['from' => $selectedDate->copy()->startOfMonth()->toDateString(), 'to' => $selectedDate->toDateString()])">
                            Monitoring Perwalian
                        </x-button>
                    </x-slot:headerAction>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center num-tabular">
                        <div class="rounded-lg bg-n-50 border border-n-200 p-3">
                            <div class="text-2xl font-bold text-n-900">{{ $perwalianSummary['scheduled'] }}</div>
                            <div class="text-sm text-n-600">Terjadwal</div>
                        </div>
                        <div class="rounded-lg bg-n-50 border border-n-200 p-3">
                            <div class="text-2xl font-bold text-brand-800">{{ $perwalianSummary['filled'] }}</div>
                            <div class="text-sm text-n-600">Terisi</div>
                        </div>
                        <div class="rounded-lg bg-n-50 border border-n-200 p-3">
                            <div class="text-2xl font-bold text-info-800">{{ $perwalianSummary['waiting_validation'] }}</div>
                            <div class="text-sm text-n-600">Disahkan</div>
                        </div>
                        <div class="rounded-lg bg-n-50 border border-n-200 p-3">
                            <div class="text-2xl font-bold text-ok-800">{{ $perwalianSummary['validated'] }}</div>
                            <div class="text-sm text-n-600">Divalidasi</div>
                        </div>
                    </div>
                </x-card>
            @endif

            @if ($cocurricularSummary)
                <x-card title="Ringkasan Kokurikuler ({{ $selectedDate->translatedFormat('d M Y') }})" subtitle="Sesi kegiatan dan antrean jurnal kokurikuler.">
                    <x-slot:headerAction>
                        <x-button variant="secondary" size="sm" :href="route('monitoring.cocurricular', ['from' => $selectedDate->copy()->startOfMonth()->toDateString(), 'to' => $selectedDate->toDateString()])">
                            Monitoring Kokurikuler
                        </x-button>
                    </x-slot:headerAction>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center num-tabular">
                        <div class="rounded-lg bg-n-50 border border-n-200 p-3">
                            <div class="text-2xl font-bold text-info-800">{{ $cocurricularSummary['planned'] }}</div>
                            <div class="text-sm text-n-600">Planned</div>
                        </div>
                        <div class="rounded-lg bg-n-50 border border-n-200 p-3">
                            <div class="text-2xl font-bold text-ok-800">{{ $cocurricularSummary['held'] }}</div>
                            <div class="text-sm text-n-600">Held</div>
                        </div>
                        <div class="rounded-lg bg-n-50 border border-n-200 p-3">
                            <div class="text-2xl font-bold text-danger-800">{{ $cocurricularSummary['cancelled'] }}</div>
                            <div class="text-sm text-n-600">Batal</div>
                        </div>
                        <div class="rounded-lg bg-n-50 border border-n-200 p-3">
                            <div class="text-2xl font-bold text-brand-800">{{ $cocurricularSummary['waiting_validation'] }}</div>
                            <div class="text-sm text-n-600">Siap Validasi</div>
                        </div>
                    </div>
                </x-card>
            @endif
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
                    <div class="px-5 py-4 flex items-center justify-between gap-3 hover:bg-n-50/70 transition-colors">
                        <div class="min-w-0">
                            <div class="font-semibold text-[0.9375rem] text-n-900 truncate">{{ $sch->classGroup->name }} — {{ $sch->subject->name }}</div>
                            <div class="text-sm text-n-600 num-tabular">{{ $sch->dayName() }}, {{ $sch->periodLabel() }} ({{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }})</div>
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
                    <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3 hover:bg-n-50/70 transition-colors">
                        <div class="min-w-0">
                            <div class="font-semibold text-[0.9375rem] text-n-900 truncate">{{ $sch->classGroup->name }} ({{ $sch->classGroup->program->code }}) — {{ $sch->subject->name }}</div>
                            <div class="text-sm text-n-600">{{ $sch->periodLabel() }} &bull; {{ $sch->teacher?->name ?? 'Tanpa Guru' }}</div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <x-journal-status :status="null" />
                            @role('waka_kurikulum')
                                @if ($sch->teacher_id)
                                    <button type="button"
                                        data-open-mark-absent
                                        data-schedule-id="{{ $sch->id }}"
                                        data-date="{{ $selectedDate->toDateString() }}"
                                        data-summary="{{ $sch->classGroup->name }} — {{ $sch->subject->name }} ({{ $sch->teacher?->name }})"
                                        class="min-h-10 px-3 py-1.5 rounded-lg border border-danger-600/50 bg-surface text-xs font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                                        Tandai Berhalangan
                                    </button>
                                @endif
                            @endrole
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="check-circle" title="Semua jadwal sudah terisi" description="Tidak ada jurnal yang tertunda pada tanggal terpilih." />
                @endforelse
            </div>
        </x-card>
    </div>

    @role('waka_kurikulum')
        <div id="mark-absent-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="mark-absent-title">
            <div class="fixed inset-0 bg-n-900/60" data-close-mark-absent></div>
            <div class="relative z-10 w-full max-w-md rounded-[var(--radius-card)] bg-surface border border-n-200 p-6 shadow-[var(--shadow-elevated)] space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="mark-absent-title" class="text-lg font-bold text-n-900">Tandai Guru Berhalangan (Darurat)</h3>
                        <p id="mark-absent-summary" class="mt-1 text-sm font-medium text-brand-800"></p>
                    </div>
                    <button type="button" data-close-mark-absent aria-label="Tutup" class="min-h-10 min-w-10 inline-flex items-center justify-center rounded-lg text-n-600 hover:bg-n-100 cursor-pointer">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>

                <form method="POST" action="{{ route('journals.mark-absent') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="schedule_id" id="mark-absent-schedule-id">
                    <input type="hidden" name="date" id="mark-absent-date">

                    <x-field label="Alasan Ketidakhadiran" for="mark-absent-reason" name="absence_reason" :required="true">
                        <x-select id="mark-absent-reason" name="absence_reason" required>
                            @foreach (\App\Support\SessionStatus::absenceReasons() as $rKey => $rLabel)
                                <option value="{{ $rKey }}">{{ $rLabel }}</option>
                            @endforeach
                        </x-select>
                    </x-field>

                    <x-field label="Catatan Waka Kurikulum" for="mark-absent-note" name="note" :optional="true">
                        <x-textarea id="mark-absent-note" name="note" rows="2" placeholder="Keterangan tambahan (mis. guru sedang dirawat / izin mendadak)..." />
                    </x-field>

                    <div class="pt-2 flex justify-end gap-2.5">
                        <x-button type="button" variant="secondary" data-close-mark-absent>Batal</x-button>
                        <x-button type="submit" variant="danger" icon="user-minus">Simpan &amp; Tandai Berhalangan</x-button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            (function () {
                const modal = document.getElementById('mark-absent-modal');
                if (!modal) return;
                const schIn = document.getElementById('mark-absent-schedule-id');
                const dateIn = document.getElementById('mark-absent-date');
                const sumEl = document.getElementById('mark-absent-summary');

                document.querySelectorAll('[data-open-mark-absent]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        schIn.value = btn.dataset.scheduleId || '';
                        dateIn.value = btn.dataset.date || '';
                        sumEl.textContent = btn.dataset.summary || '';
                        modal.classList.remove('hidden');
                    });
                });
                modal.querySelectorAll('[data-close-mark-absent]').forEach((el) => {
                    el.addEventListener('click', () => modal.classList.add('hidden'));
                });
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                        modal.classList.add('hidden');
                    }
                });
            })();
        </script>
    @endrole

    @if ($isMonitor && ($displacedLessons ?? collect())->isNotEmpty())
        <x-card class="mt-6" title="Pelajaran Berpotensi Tergeser Kegiatan Kokurikuler ({{ $displacedLessons->count() }})" subtitle="Pelajaran reguler yang jamnya beririsan dengan sesi kokurikuler pada {{ $selectedDate->translatedFormat('d M Y') }}. Guru dapat menandai status 'Kelas Mengikuti Kegiatan'." :padding="false">
            <div class="divide-y divide-n-200">
                @foreach ($displacedLessons as $item)
                    @php($dSch = $item['schedule'])
                    @php($dSess = $item['session'])
                    <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-n-50/70">
                        <div class="space-y-1 min-w-0">
                            <div class="font-semibold text-n-900">{{ $dSch->classGroup->name }} — {{ $dSch->subject->name }}</div>
                            <div class="text-sm text-n-600 num-tabular">
                                {{ $dSch->periodLabel() }} ({{ substr($dSch->starts_at, 0, 5) }}–{{ substr($dSch->ends_at, 0, 5) }}) &bull; Guru: {{ $dSch->teacher?->name ?? 'Tanpa Guru' }}
                            </div>
                            <div class="text-sm text-brand-800">
                                Kegiatan: <strong>{{ $dSess->title }}</strong> ({{ substr((string) $dSess->starts_at, 0, 5) }}–{{ substr((string) $dSess->ends_at, 0, 5) }})
                            </div>
                        </div>
                        <div class="shrink-0">
                            @if ($item['marked_class_activity'])
                                <x-session-status status="class_activity" />
                            @elseif ($item['journal'])
                                <x-session-status :status="$item['journal']->session_status" :reason="$item['journal']->absence_reason" />
                            @else
                                <x-status-badge tone="warn" icon="clock">Belum Ditandai Guru</x-status-badge>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif
@endif
@endsection
