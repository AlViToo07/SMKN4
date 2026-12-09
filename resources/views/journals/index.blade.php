@extends('layouts.app')

@section('title', 'Jurnal Pembelajaran Guru')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Jurnal Pembelajaran Guru</h1>
        <p class="text-sm text-slate-500">
            @if ($isTeacher)
                Buat jurnal baru atau lengkapi jurnal dari jadwal blok pada tanggal terpilih.
            @else
                Mode pemantauan jurnal pembelajaran (Admin/Waka memantau dan memvalidasi jurnal yang disahkan guru).
            @endif
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if ($isTeacher)
            <a href="{{ route('journals.create', ['date' => $date->toDateString()]) }}"
                class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">
                + Buat Jurnal Baru
            </a>
        @endif
        @if ($canMonitorAll)
            <a href="{{ route('journals.validation') }}"
                class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                Antrean Validasi
            </a>
        @endif

        <form method="GET" action="{{ route('journals.index') }}" class="flex flex-wrap items-center gap-2">
            @if ($canMonitorAll)
                <select name="scope" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="all" @selected($scope === 'all')>Semua Jadwal</option>
                    @if ($isTeacher)
                        <option value="mine" @selected($scope === 'mine')>Jadwal Saya</option>
                    @endif
                </select>
            @endif
            <input type="date" name="date" value="{{ $date->toDateString() }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium cursor-pointer">Tampilkan</button>
        </form>
    </div>
</div>

@if (! $isEffectiveDay)
    <div class="rounded-xl bg-amber-50 border border-amber-200 p-6 text-amber-900">
        Tanggal {{ $date->format('d M Y') }} bukan hari efektif ({{ $holiday ? $holiday->type . ': ' . $holiday->note : 'Akhir Pekan' }}).
    </div>
@else
    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden mb-6">
        <div class="px-5 py-3 border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-600">
            Jadwal Blok Terjadwal
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Jam / Waktu</th>
                        <th class="px-4 py-3 text-left">Rombel</th>
                        <th class="px-4 py-3 text-left">Mapel</th>
                        <th class="px-4 py-3 text-left">Guru Jadwal</th>
                        <th class="px-4 py-3 text-left">Sesi</th>
                        <th class="px-4 py-3 text-left">Status Jurnal</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($schedules as $sch)
                        @php($j = $sch->todayJournal)
                        <tr>
                            <td class="px-4 py-3 font-medium">
                                {{ $sch->periodLabel() }}
                                <div class="text-xs text-slate-400">{{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }}</div>
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $sch->classGroup->name }}</td>
                            <td class="px-4 py-3">{{ $sch->subject->name }}</td>
                            <td class="px-4 py-3">
                                @if ($sch->teacher)
                                    {{ $sch->teacher->name }}
                                @else
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-100 text-rose-700">BELUM ADA GURU</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">
                                {{ $j ? (\App\Models\TeacherJournal::SESSION_STATUSES[$j->session_status] ?? $j->session_status) : '—' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($j)
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-semibold
                                        {{ $j->status === 'validated' ? 'bg-emerald-100 text-emerald-800' : ($j->status === 'signed' ? 'bg-indigo-100 text-indigo-800' : ($j->status === 'returned' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700')) }}">
                                        {{ strtoupper($j->status) }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">Belum Diisi</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if ($j)
                                    <a href="{{ route('journals.show', $j) }}"
                                        class="inline-flex px-3 py-1.5 rounded-lg {{ $j->status === 'signed' && $canMonitorAll ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100' }} text-xs font-semibold">
                                        @if ($isTeacher && $j->isEditable() && ($j->teacher_id === auth()->user()->teacher?->id || $sch->teacher_id === auth()->user()->teacher?->id))
                                            Edit Jurnal
                                        @elseif ($canMonitorAll && $j->status === 'signed')
                                            Pantau &amp; Validasi
                                        @else
                                            Pantau / Lihat
                                        @endif
                                    </a>
                                @elseif ($isTeacher)
                                    <a href="{{ route('journals.edit', ['schedule' => $sch->id, 'date' => $date->toDateString()]) }}"
                                        class="inline-flex px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100">
                                        Isi Jurnal
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">Menunggu Guru</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada jadwal aktif pada tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($standaloneJournals->isNotEmpty())
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                Jurnal Tambahan / Di Luar Jadwal Tetap
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left">Jam / Waktu</th>
                            <th class="px-4 py-3 text-left">Rombel</th>
                            <th class="px-4 py-3 text-left">Mapel</th>
                            <th class="px-4 py-3 text-left">Guru Pelaksana</th>
                            <th class="px-4 py-3 text-left">Status Jurnal</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($standaloneJournals as $j)
                            <tr>
                                <td class="px-4 py-3 font-medium">
                                    Jam ke-{{ $j->period_start }}–{{ $j->period_end }}
                                    <div class="text-xs text-slate-400">{{ substr($j->starts_at, 0, 5) }}–{{ substr($j->ends_at, 0, 5) }}</div>
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-900">{{ $j->classGroup->name }}</td>
                                <td class="px-4 py-3">{{ $j->subject->name }}</td>
                                <td class="px-4 py-3">{{ $j->teacher?->name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-semibold
                                        {{ $j->status === 'validated' ? 'bg-emerald-100 text-emerald-800' : ($j->status === 'signed' ? 'bg-indigo-100 text-indigo-800' : ($j->status === 'returned' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700')) }}">
                                        {{ strtoupper($j->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('journals.show', $j) }}"
                                        class="inline-flex px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100">
                                        @if ($isTeacher && $j->isEditable() && $j->teacher_id === auth()->user()->teacher?->id)
                                            Edit Jurnal
                                        @elseif ($canMonitorAll && $j->status === 'signed')
                                            Pantau &amp; Validasi
                                        @else
                                            Pantau / Lihat
                                        @endif
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif
@endsection
