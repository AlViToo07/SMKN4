@extends('layouts.app')

@section('title', 'Rombongan Belajar')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Rombongan Belajar (Rombel)</h1>
    <p class="text-sm text-slate-500">Menetapkan wali kelas otomatis memberikan peran <code>wali_kelas</code> pada akun guru terkait.</p>
</div>

<div class="bg-white border border-slate-200 rounded-xl p-5 mb-6">
    <h2 class="font-semibold text-slate-900 mb-3">Tambah Rombel</h2>
    <form method="POST" action="{{ route('admin.class-groups.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3 text-sm">
        @csrf
        <select name="academic_year_id" required class="rounded-lg border border-slate-300 px-3 py-2">
            @foreach ($academicYears as $ay)
                <option value="{{ $ay->id }}" @selected($ay->is_current)>{{ $ay->name }}</option>
            @endforeach
        </select>
        <select name="program_id" required class="rounded-lg border border-slate-300 px-3 py-2">
            @foreach ($programs as $p)
                <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
            @endforeach
        </select>
        <select name="grade" required class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="10">Tingkat 10</option>
            <option value="11">Tingkat 11</option>
            <option value="12">Tingkat 12</option>
        </select>
        <input type="text" name="name" placeholder="Nama (X TM 1)" required class="rounded-lg border border-slate-300 px-3 py-2">
        <select name="homeroom_teacher_id" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">-- Wali Kelas (Opsional) --</option>
            @foreach ($teachers as $t)
                <option value="{{ $t->id }}">{{ $t->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold cursor-pointer">Tambah</button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Tahun Ajaran</th>
                    <th class="px-4 py-3 text-left">Rombel</th>
                    <th class="px-4 py-3 text-left">Program</th>
                    <th class="px-4 py-3 text-left">Tingkat</th>
                    <th class="px-4 py-3 text-left">Siswa</th>
                    <th class="px-4 py-3 text-left">Wali Kelas</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($classGroups as $cg)
                    <tr>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $cg->academicYear->name }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $cg->name }}</td>
                        <td class="px-4 py-3">{{ $cg->program->code }}</td>
                        <td class="px-4 py-3">{{ $cg->grade }}</td>
                        <td class="px-4 py-3">{{ $cg->students_count }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.class-groups.update', $cg) }}" class="flex items-center gap-2">
                                @csrf @method('PUT')
                                <input type="hidden" name="academic_year_id" value="{{ $cg->academic_year_id }}">
                                <input type="hidden" name="program_id" value="{{ $cg->program_id }}">
                                <input type="hidden" name="name" value="{{ $cg->name }}">
                                <input type="hidden" name="grade" value="{{ $cg->grade }}">
                                <input type="hidden" name="active" value="{{ $cg->active ? 1 : 0 }}">
                                <select name="homeroom_teacher_id" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    <option value="">-- Belum Ada --</option>
                                    @foreach ($teachers as $t)
                                        <option value="{{ $t->id }}" @selected($cg->homeroom_teacher_id === $t->id)>{{ $t->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer">Simpan</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.class-groups.destroy', $cg) }}" class="inline">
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
<div class="mt-4">{{ $classGroups->links() }}</div>
@endsection
