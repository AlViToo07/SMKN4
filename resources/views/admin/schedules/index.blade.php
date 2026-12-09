@extends('layouts.app')

@section('title', 'Jadwal Blok')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Jadwal Blok Pembelajaran</h1>
        <p class="text-sm text-slate-500">Validasi bentrok blok rombel &amp; guru otomatis. Guru boleh kosong, ruang berupa teks bebas.</p>
    </div>

    <form method="GET" action="{{ route('admin.schedules.index') }}" class="flex flex-wrap items-center gap-2">
        <select name="semester_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            @foreach ($semesters as $sem)
                <option value="{{ $sem->id }}" @selected($selectedSemesterId === $sem->id)>{{ $sem->academicYear->name }} - {{ $sem->name }}</option>
            @endforeach
        </select>
        <select name="class_group_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Rombel</option>
            @foreach ($classGroups as $cg)
                <option value="{{ $cg->id }}" @selected((string)$selectedClassGroupId === (string)$cg->id)>{{ $cg->name }}</option>
            @endforeach
        </select>
        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-300 rounded-lg px-3 py-2">
            <input type="checkbox" name="without_teacher" value="1" @checked($onlyWithoutTeacher)> Tanpa Guru
        </label>
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium cursor-pointer">Filter</button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl p-5 mb-6">
    <h2 class="font-semibold text-slate-900 mb-3">Tambah Jadwal Blok</h2>
    <form method="POST" action="{{ route('admin.schedules.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3 text-sm">
        @csrf
        <select name="semester_id" required class="rounded-lg border border-slate-300 px-3 py-2">
            @foreach ($semesters as $sem)
                <option value="{{ $sem->id }}" @selected($selectedSemesterId === $sem->id)>{{ $sem->academicYear->name }} - {{ $sem->name }}</option>
            @endforeach
        </select>
        <select name="class_group_id" required class="rounded-lg border border-slate-300 px-3 py-2">
            @foreach ($classGroups as $cg)
                <option value="{{ $cg->id }}">{{ $cg->name }}</option>
            @endforeach
        </select>
        <select name="subject_id" required class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2">
            @foreach ($subjects as $sub)
                <option value="{{ $sub->id }}">{{ $sub->name }} (Kls {{ $sub->grade }} / {{ $sub->program?->code ?? 'Umum' }})</option>
            @endforeach
        </select>
        <select name="teacher_id" class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2">
            <option value="">-- Belum Ada Guru (Opsional) --</option>
            @foreach ($teachers as $t)
                <option value="{{ $t->id }}">{{ $t->name }}</option>
            @endforeach
        </select>

        <select name="day_of_week" required class="rounded-lg border border-slate-300 px-3 py-2">
            @foreach ($dayNames as $num => $label)
                <option value="{{ $num }}">{{ $label }}</option>
            @endforeach
        </select>
        <input type="number" name="period_start" min="1" max="15" value="1" placeholder="Jam Mulai" required class="rounded-lg border border-slate-300 px-3 py-2">
        <input type="number" name="period_end" min="1" max="15" value="2" placeholder="Jam Selesai" required class="rounded-lg border border-slate-300 px-3 py-2">
        <input type="time" name="starts_at" value="07:00" required class="rounded-lg border border-slate-300 px-3 py-2">
        <input type="time" name="ends_at" value="08:30" required class="rounded-lg border border-slate-300 px-3 py-2">
        <div class="flex gap-2">
            <input type="text" name="room" placeholder="Ruang (teks)" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold cursor-pointer">Simpan</button>
        </div>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Hari &amp; Jam</th>
                    <th class="px-4 py-3 text-left">Rombel</th>
                    <th class="px-4 py-3 text-left">Mapel</th>
                    <th class="px-4 py-3 text-left">Pengampu &amp; Ruang</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($schedules as $sch)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold">{{ $sch->dayName() }}, {{ $sch->periodLabel() }}</div>
                            <div class="text-xs text-slate-400">{{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }}</div>
                        </td>
                        <td class="px-4 py-3 font-semibold">{{ $sch->classGroup->name }}</td>
                        <td class="px-4 py-3">{{ $sch->subject->name }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.schedules.update', $sch) }}" class="flex flex-wrap items-center gap-2">
                                @csrf @method('PUT')
                                <select name="teacher_id" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    <option value="">BELUM ADA GURU</option>
                                    @foreach ($teachers as $t)
                                        <option value="{{ $t->id }}" @selected($sch->teacher_id === $t->id)>{{ $t->name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="room" value="{{ $sch->room }}" placeholder="Ruang" class="w-28 rounded border border-slate-300 px-2 py-1 text-xs">
                                <button type="submit" class="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer">Update</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.schedules.destroy', $sch) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-rose-600 hover:underline cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $schedules->links() }}</div>
@endsection
