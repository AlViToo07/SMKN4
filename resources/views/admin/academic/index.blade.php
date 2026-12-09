@extends('layouts.app')

@section('title', 'Struktur Akademik')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Tahun Ajaran, Semester, Program Keahlian &amp; Hari Libur</h1>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Tahun Ajaran & Semester --}}
    <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
        <h2 class="font-semibold text-slate-900">Tahun Ajaran &amp; Semester</h2>
        <form method="POST" action="{{ route('admin.academic.years.store') }}" class="grid grid-cols-2 gap-2 text-sm">
            @csrf
            <input type="text" name="name" placeholder="2026/2027" required class="rounded-lg border border-slate-300 px-3 py-2">
            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                <input type="checkbox" name="is_current" value="1"> Jadikan Aktif
            </label>
            <input type="date" name="starts_on" required class="rounded-lg border border-slate-300 px-3 py-2">
            <input type="date" name="ends_on" required class="rounded-lg border border-slate-300 px-3 py-2">
            <button type="submit" class="col-span-2 py-2 rounded-lg bg-indigo-600 text-white font-semibold cursor-pointer">Tambah Tahun Ajaran</button>
        </form>

        <form method="POST" action="{{ route('admin.academic.semesters.store') }}" class="grid grid-cols-2 gap-2 text-sm pt-4 border-t border-slate-200">
            @csrf
            <select name="academic_year_id" required class="rounded-lg border border-slate-300 px-3 py-2">
                @foreach ($academicYears as $ay)
                    <option value="{{ $ay->id }}">{{ $ay->name }}</option>
                @endforeach
            </select>
            <select name="name" required class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="Ganjil">Ganjil</option>
                <option value="Genap">Genap</option>
            </select>
            <input type="date" name="starts_on" required class="rounded-lg border border-slate-300 px-3 py-2">
            <input type="date" name="ends_on" required class="rounded-lg border border-slate-300 px-3 py-2">
            <label class="col-span-2 inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                <input type="checkbox" name="is_current" value="1"> Jadikan Semester Aktif
            </label>
            <button type="submit" class="col-span-2 py-2 rounded-lg bg-slate-800 text-white font-semibold cursor-pointer">Simpan Semester</button>
        </form>

        <div class="space-y-2 pt-3 border-t border-slate-200 text-xs">
            @foreach ($academicYears as $ay)
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900">{{ $ay->name }} ({{ $ay->starts_on->format('d M Y') }} – {{ $ay->ends_on->format('d M Y') }})</span>
                        @if ($ay->is_current)
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">AKTIF</span>
                        @else
                            <form method="POST" action="{{ route('admin.academic.years.current', $ay) }}">
                                @csrf
                                <button type="submit" class="text-indigo-600 font-semibold hover:underline cursor-pointer">Aktifkan</button>
                            </form>
                        @endif
                    </div>
                    <div class="mt-2 space-y-1 pl-3 border-l-2 border-slate-300">
                        @foreach ($ay->semesters as $sem)
                            <div class="flex items-center justify-between">
                                <span>{{ $sem->name }} ({{ $sem->starts_on->format('d M Y') }} – {{ $sem->ends_on->format('d M Y') }})</span>
                                @if ($sem->is_current)
                                    <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-semibold">SEMESTER AKTIF</span>
                                @else
                                    <form method="POST" action="{{ route('admin.academic.semesters.current', $sem) }}">
                                        @csrf
                                        <button type="submit" class="text-indigo-600 hover:underline cursor-pointer">Aktifkan</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Program Keahlian & Hari Libur --}}
    <div class="space-y-6">
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <h2 class="font-semibold text-slate-900 mb-3">Program Keahlian</h2>
            <form method="POST" action="{{ route('admin.academic.programs.store') }}" class="flex gap-2 mb-4 text-sm">
                @csrf
                <input type="text" name="code" placeholder="Kode (TM)" required class="w-28 rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="name" placeholder="Nama Program Keahlian" required class="flex-1 rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold cursor-pointer">Tambah</button>
            </form>
            <div class="divide-y divide-slate-100 text-sm">
                @foreach ($programs as $prog)
                    <div class="py-2 flex items-center justify-between">
                        <div><span class="font-mono font-bold text-indigo-700">{{ $prog->code }}</span> &mdash; {{ $prog->name }}</div>
                        <form method="POST" action="{{ route('admin.academic.programs.destroy', $prog) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-rose-600 hover:underline cursor-pointer">Hapus</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <h2 class="font-semibold text-slate-900 mb-3">Hari Libur / Ujian / Kegiatan</h2>
            <form method="POST" action="{{ route('admin.academic.holidays.store') }}" class="grid grid-cols-2 gap-2 mb-4 text-sm">
                @csrf
                <select name="semester_id" required class="rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($semesters as $sem)
                        <option value="{{ $sem->id }}">{{ $sem->academicYear->name }} - {{ $sem->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" required class="rounded-lg border border-slate-300 px-3 py-2">
                <select name="type" required class="rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($holidayTypes as $ht)
                        <option value="{{ $ht }}">{{ ucfirst($ht) }}</option>
                    @endforeach
                </select>
                <input type="text" name="note" placeholder="Keterangan" class="rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="col-span-2 py-2 rounded-lg bg-slate-800 text-white font-semibold cursor-pointer">Simpan Hari Non-Efektif</button>
            </form>
            <div class="divide-y divide-slate-100 text-xs max-h-60 overflow-y-auto">
                @foreach ($holidays as $h)
                    <div class="py-2 flex items-center justify-between">
                        <div>
                            <span class="font-semibold">{{ $h->date->format('d M Y') }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold ml-1">{{ $h->type }}</span>
                            <span class="text-slate-600 ml-1">{{ $h->note }}</span>
                        </div>
                        <form method="POST" action="{{ route('admin.academic.holidays.destroy', $h) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:underline cursor-pointer">Hapus</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
