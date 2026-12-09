@extends('layouts.app')

@section('title', 'Rekap Kehadiran Semester')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Rekap Kehadiran Semester</h1>
        <p class="text-sm text-slate-500">Agregasi H / I / S / A / D berdasarkan rentang tanggal semester.</p>
    </div>

    <form method="GET" action="{{ route('attendance.recap') }}" class="flex flex-wrap items-center gap-2">
        <select name="semester_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            @foreach ($semesters as $sem)
                <option value="{{ $sem->id }}" @selected($selectedSemester?->id === $sem->id)>
                    {{ $sem->academicYear->name }} - {{ $sem->name }}
                </option>
            @endforeach
        </select>
        <select name="class_group_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            @foreach ($classGroups as $cg)
                <option value="{{ $cg->id }}" @selected($selectedClass?->id === $cg->id)>{{ $cg->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium cursor-pointer">Tampilkan</button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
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
                @forelse ($recap as $row)
                    <tr>
                        <td class="px-4 py-2.5 font-mono text-xs text-slate-500">{{ $row->student_no }}</td>
                        <td class="px-4 py-2.5 font-medium text-slate-900">{{ $row->name }}</td>
                        <td class="px-4 py-2.5 text-center font-semibold text-emerald-700">{{ $row->hadir }}</td>
                        <td class="px-4 py-2.5 text-center text-sky-700">{{ $row->izin }}</td>
                        <td class="px-4 py-2.5 text-center text-amber-700">{{ $row->sakit }}</td>
                        <td class="px-4 py-2.5 text-center font-semibold {{ $row->alpa > 0 ? 'text-rose-700' : 'text-slate-400' }}">{{ $row->alpa }}</td>
                        <td class="px-4 py-2.5 text-center text-indigo-700">{{ $row->dispensasi }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">Pilih semester dan rombel untuk melihat rekap.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
