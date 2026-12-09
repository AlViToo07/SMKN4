@extends('layouts.app')

@section('title', 'Dashboard KPI')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Dashboard Monitoring SIMPJ</h1>
        <p class="text-sm text-slate-500">
            Semester Aktif:
            <span class="font-semibold text-slate-700">
                {{ $kpi['semester'] ? $kpi['semester']->academicYear->name . ' - ' . $kpi['semester']->name : 'Belum ditetapkan' }}
            </span>
            @if (! $kpi['is_effective_day'])
                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-800">
                    {{ $kpi['holiday'] ? 'Hari ' . ucfirst($kpi['holiday']->type) . ($kpi['holiday']->note ? ': ' . $kpi['holiday']->note : '') : 'Akhir Pekan' }}
                </span>
            @endif
        </p>
    </div>

    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
        <input type="date" name="date" value="{{ $selectedDate->toDateString() }}"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium hover:bg-slate-900 cursor-pointer">
            Tampilkan
        </button>
    </form>
</div>

{{-- 4 KPI Dashboard (ERD v2 Bagian 6) --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">1. Kehadiran Guru</div>
        <div class="mt-2 text-3xl font-bold text-slate-900">
            {{ $kpi['kpi_teacher_attendance']['percentage'] !== null ? $kpi['kpi_teacher_attendance']['percentage'] . '%' : '—' }}
        </div>
        <div class="mt-1 text-xs text-slate-500">
            {{ $kpi['kpi_teacher_attendance']['present'] }} / {{ $kpi['kpi_teacher_attendance']['scheduled'] }} guru terjadwal (jurnal terlaksana/diganti)
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">2. Kehadiran Siswa</div>
        <div class="mt-2 text-3xl font-bold text-slate-900">
            {{ $kpi['kpi_student_attendance']['percentage'] !== null ? $kpi['kpi_student_attendance']['percentage'] . '%' : '—' }}
        </div>
        <div class="mt-1 text-xs text-slate-500">
            H: {{ $kpi['kpi_student_attendance']['hadir'] }} / {{ $kpi['kpi_student_attendance']['total'] }}
            &bull; <span class="font-semibold text-indigo-700">Dispensasi: {{ $kpi['kpi_student_attendance']['dispensasi'] }}</span>
            &bull; S:{{ $kpi['kpi_student_attendance']['sakit'] }} I:{{ $kpi['kpi_student_attendance']['izin'] }} A:{{ $kpi['kpi_student_attendance']['alpa'] }}
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">3. Ketersediaan Guru</div>
        <div class="mt-2 text-3xl font-bold text-slate-900">
            {{ $kpi['kpi_teacher_availability']['percentage'] !== null ? $kpi['kpi_teacher_availability']['percentage'] . '%' : '—' }}
        </div>
        <div class="mt-1 text-xs text-slate-500">
            {{ $kpi['kpi_teacher_availability']['assigned'] }} / {{ $kpi['kpi_teacher_availability']['total'] }} jadwal aktif memiliki pengampu
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">4. Pelaksanaan Jurnal</div>
        <div class="mt-2 text-3xl font-bold text-slate-900">
            {{ $kpi['kpi_journal_execution']['percentage'] !== null ? $kpi['kpi_journal_execution']['percentage'] . '%' : '—' }}
        </div>
        <div class="mt-1 text-xs text-slate-500">
            {{ $kpi['kpi_journal_execution']['completed'] }} / {{ $kpi['kpi_journal_execution']['scheduled'] }} blok berstatus sah/tervalidasi
        </div>
    </div>
</div>

{{-- Ringkasan Tugas Peran --}}
@if ($pendingValidations > 0 || $pendingCorrections > 0 || $pendingWeeklyReviews > 0)
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        @if ($pendingValidations > 0)
            <a href="{{ route('journals.validation') }}" class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 hover:bg-indigo-100">
                <div class="text-xs font-semibold text-indigo-700 uppercase">Antrean Validasi Jurnal</div>
                <div class="text-xl font-bold text-indigo-900 mt-1">{{ $pendingValidations }} jurnal menunggu validasi Waka</div>
            </a>
        @endif
        @if ($pendingCorrections > 0)
            <a href="{{ route('corrections.index') }}" class="bg-amber-50 border border-amber-200 rounded-xl p-4 hover:bg-amber-100">
                <div class="text-xs font-semibold text-amber-700 uppercase">Permintaan Koreksi</div>
                <div class="text-xl font-bold text-amber-900 mt-1">{{ $pendingCorrections }} permintaan menunggu keputusan</div>
            </a>
        @endif
        @if ($pendingWeeklyReviews > 0)
            <a href="{{ route('attendance.weekly.index') }}" class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 hover:bg-emerald-100">
                <div class="text-xs font-semibold text-emerald-700 uppercase">Cek Silang Wali Kelas</div>
                <div class="text-xl font-bold text-emerald-900 mt-1">{{ $pendingWeeklyReviews }} rekap mingguan perlu dicek</div>
            </a>
        @endif
    </div>
@endif

{{-- Jadwal Mengajar Guru Hari Ini --}}
@if ($myTodaySchedules->isNotEmpty())
    <div class="bg-white border border-slate-200 rounded-xl shadow-xs mb-6 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-semibold text-slate-900">Jadwal Mengajar Saya ({{ $selectedDate->format('d M Y') }})</h2>
            <a href="{{ route('journals.index', ['date' => $selectedDate->toDateString()]) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Lihat semua jurnal</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Jam / Waktu</th>
                        <th class="px-4 py-3 text-left">Rombel</th>
                        <th class="px-4 py-3 text-left">Mata Pelajaran</th>
                        <th class="px-4 py-3 text-left">Ruang</th>
                        <th class="px-4 py-3 text-left">Status Jurnal</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($myTodaySchedules as $sch)
                        @php($j = $sch->todayJournal)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $sch->periodLabel() }} <span class="text-xs text-slate-500">({{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }})</span></td>
                            <td class="px-4 py-3">{{ $sch->classGroup->name }}</td>
                            <td class="px-4 py-3">{{ $sch->subject->name }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $sch->room ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ $j ? strtoupper($j->status) : 'Belum Diisi' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('journals.edit', ['schedule' => $sch->id, 'date' => $selectedDate->toDateString()]) }}" class="text-indigo-600 font-semibold hover:underline">
                                    {{ $j ? 'Buka Jurnal' : 'Isi Jurnal' }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Jadwal Tanpa Guru --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-semibold text-slate-900">Jadwal Tanpa Guru ({{ $kpi['schedules_without_teacher']->count() }})</h2>
            @role('admin')
                <a href="{{ route('admin.schedules.index', ['without_teacher' => 1]) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Kelola</a>
            @endrole
        </div>
        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 text-sm">
            @forelse ($kpi['schedules_without_teacher'] as $sch)
                <div class="px-5 py-3 flex items-center justify-between">
                    <div>
                        <div class="font-medium text-slate-900">{{ $sch->classGroup->name }} — {{ $sch->subject->name }}</div>
                        <div class="text-xs text-slate-500">{{ $sch->dayName() }}, {{ $sch->periodLabel() }} ({{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }})</div>
                    </div>
                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-100 text-rose-700">BELUM ADA GURU</span>
                </div>
            @empty
                <div class="px-5 py-6 text-center text-sm text-slate-500">Semua jadwal aktif sudah memiliki guru pengampu.</div>
            @endforelse
        </div>
    </div>

    {{-- Jurnal Belum Diisi --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-semibold text-slate-900">Jurnal Belum Diisi ({{ $kpi['unfilled_journals']->count() }})</h2>
            <a href="{{ route('journals.index', ['date' => $selectedDate->toDateString()]) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Buka Daftar</a>
        </div>
        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 text-sm">
            @forelse ($kpi['unfilled_journals'] as $sch)
                <div class="px-5 py-3 flex items-center justify-between">
                    <div>
                        <div class="font-medium text-slate-900">{{ $sch->classGroup->name }} — {{ $sch->subject->name }}</div>
                        <div class="text-xs text-slate-500">{{ $sch->periodLabel() }} &bull; {{ $sch->teacher?->name ?? 'Tanpa Guru' }}</div>
                    </div>
                    @if (auth()->user()->hasRole('guru') && auth()->user()->teacher)
                        <a href="{{ route('journals.edit', ['schedule' => $sch->id, 'date' => $selectedDate->toDateString()]) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Isi / Catat</a>
                    @else
                        <span class="text-xs font-medium text-slate-400">Menunggu Guru</span>
                    @endif
                </div>
            @empty
                <div class="px-5 py-6 text-center text-sm text-slate-500">Tidak ada jurnal yang tertunda pada tanggal ini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
