@extends('layouts.app')

@section('title', 'Cek Silang Mingguan Wali Kelas')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Cek Silang Mingguan Wali Kelas</h1>
        <p class="text-sm text-slate-500">Periode Senin–Jumat: {{ $weekStart->format('d M Y') }} s/d {{ $weekEnd->format('d M Y') }}</p>
    </div>

    <form method="GET" action="{{ route('attendance.weekly.index') }}" class="flex flex-wrap items-center gap-2">
        <select name="class_group_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            @foreach ($classGroups as $cg)
                <option value="{{ $cg->id }}" @selected($selectedClass?->id === $cg->id)>{{ $cg->name }}</option>
            @endforeach
        </select>
        <input type="date" name="week_date" value="{{ $weekStart->toDateString() }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium cursor-pointer">Tampilkan</button>
    </form>
</div>

@if (! $selectedClass)
    <div class="bg-white border border-slate-200 rounded-xl p-6 text-sm text-slate-600">
        Anda belum ditugaskan sebagai wali kelas pada rombel aktif mana pun.
    </div>
@else
    <div class="bg-white border border-slate-200 rounded-xl p-5 mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="text-lg font-bold text-slate-900">{{ $selectedClass->name }} ({{ $selectedClass->program->code }})</div>
            <div class="text-xs text-slate-500 mt-0.5">
                Status Rekap Mingguan:
                <span class="font-bold uppercase {{ $review->status === 'approved' ? 'text-emerald-700' : ($review->status === 'needs_correction' ? 'text-rose-700' : 'text-amber-700') }}">
                    {{ $review->status }}
                </span>
                @if ($review->reviewed_at)
                    &bull; Dicek oleh {{ $review->reviewer?->name }} pada {{ $review->reviewed_at->format('d M Y H:i') }}
                @endif
            </div>
            @if ($review->note)
                <div class="mt-2 text-xs text-slate-700 bg-slate-50 px-3 py-1.5 rounded border border-slate-200">Catatan: {{ $review->note }}</div>
            @endif
        </div>

        <div class="flex flex-wrap gap-2">
            <button type="button"
                onclick="openConfirmModal({
                    formId: 'weekly-approve-form',
                    title: 'Konfirmasi Cek Silang Mingguan',
                    message: 'Menyetujui rekap mingguan {{ $selectedClass->name }} akan mengunci seluruh absensi harian minggu ini menjadi FINAL.',
                    submitLabel: 'Sah & Finalisasi',
                    showNote: true,
                    requireNote: false,
                    noteFieldName: 'note'
                })"
                class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 cursor-pointer">
                Setujui &amp; Kunci (Sah)
            </button>
            <button type="button"
                onclick="openConfirmModal({
                    formId: 'weekly-correction-form',
                    title: 'Minta Koreksi Absensi Mingguan',
                    message: 'Absensi berstatus signed pada minggu ini akan dikembalikan menjadi draft untuk diperbaiki.',
                    submitLabel: 'Kirim Permintaan Koreksi',
                    showNote: true,
                    requireNote: true,
                    noteFieldName: 'note'
                })"
                class="px-4 py-2 rounded-lg bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 cursor-pointer">
                Minta Koreksi
            </button>
        </div>

        <form id="weekly-approve-form" method="POST" action="{{ route('attendance.weekly.decide', $review) }}" class="hidden">
            @csrf
            <input type="hidden" name="decision" value="approve">
            <input type="hidden" name="note" value="">
        </form>
        <form id="weekly-correction-form" method="POST" action="{{ route('attendance.weekly.decide', $review) }}" class="hidden">
            @csrf
            <input type="hidden" name="decision" value="needs_correction">
            <input type="hidden" name="note" value="">
        </form>
    </div>

    {{-- Status Absensi Harian Senin-Jumat --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-6">
        @for ($d = 0; $d < 5; $d++)
            @php
                $dayDate = $weekStart->copy()->addDays($d);
                $att = $dailyAttendances->first(fn ($item) => $item->date->isSameDay($dayDate));
            @endphp
            <a href="{{ route('attendance.daily.show', ['classGroup' => $selectedClass->id, 'date' => $dayDate->toDateString()]) }}"
                class="bg-white border border-slate-200 rounded-xl p-3 hover:border-indigo-300">
                <div class="text-xs font-semibold text-slate-500">{{ \App\Models\Schedule::DAY_NAMES[$d + 1] }}</div>
                <div class="text-sm font-bold text-slate-900">{{ $dayDate->format('d M') }}</div>
                <div class="mt-2">
                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-semibold
                        {{ $att?->status === 'final' ? 'bg-emerald-100 text-emerald-800' : ($att?->status === 'signed' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-600') }}">
                        {{ $att ? strtoupper($att->status) : 'Belum Ada' }}
                    </span>
                </div>
            </a>
        @endfor
    </div>

    {{-- Rekap Mingguan per Siswa --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 font-semibold text-slate-900">Rekap Kehadiran Siswa (Senin–Jumat)</div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">NIS</th>
                        <th class="px-4 py-3 text-left">Nama Siswa</th>
                        <th class="px-4 py-3 text-center">Hadir (H)</th>
                        <th class="px-4 py-3 text-center">Izin (I)</th>
                        <th class="px-4 py-3 text-center">Sakit (S)</th>
                        <th class="px-4 py-3 text-center">Alpa (A)</th>
                        <th class="px-4 py-3 text-center">Dispensasi (D)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($recap as $row)
                        <tr>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-500">{{ $row->student_no }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ $row->name }}</td>
                            <td class="px-4 py-2.5 text-center font-semibold text-emerald-700">{{ $row->hadir }}</td>
                            <td class="px-4 py-2.5 text-center text-sky-700">{{ $row->izin }}</td>
                            <td class="px-4 py-2.5 text-center text-amber-700">{{ $row->sakit }}</td>
                            <td class="px-4 py-2.5 text-center font-semibold {{ $row->alpa > 0 ? 'text-rose-700' : 'text-slate-400' }}">{{ $row->alpa }}</td>
                            <td class="px-4 py-2.5 text-center text-indigo-700">{{ $row->dispensasi }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
