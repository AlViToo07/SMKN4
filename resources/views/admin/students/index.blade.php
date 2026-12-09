@extends('layouts.app')

@section('title', 'Data Siswa')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Data Siswa</h1>
        <p class="text-sm text-slate-500">Siswa tidak memiliki akun login. Riwayat absensi aman meski <code>class_group_id</code> diperbarui saat naik kelas.</p>
    </div>

    <form method="GET" action="{{ route('admin.students.index') }}" class="flex flex-wrap gap-2">
        <select name="class_group_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Rombel</option>
            @foreach ($classGroups as $cg)
                <option value="{{ $cg->id }}" @selected((string)$selectedClassGroupId === (string)$cg->id)>{{ $cg->name }}</option>
            @endforeach
        </select>
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / NIS..." class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium cursor-pointer">Filter</button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl p-5 mb-6">
    <h2 class="font-semibold text-slate-900 mb-3">Tambah Siswa</h2>
    <form method="POST" action="{{ route('admin.students.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-sm">
        @csrf
        <input type="text" name="student_no" placeholder="NIS *" required class="rounded-lg border border-slate-300 px-3 py-2">
        <input type="text" name="name" placeholder="Nama Siswa *" required class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2">
        <select name="class_group_id" required class="rounded-lg border border-slate-300 px-3 py-2">
            @foreach ($classGroups as $cg)
                <option value="{{ $cg->id }}">{{ $cg->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold cursor-pointer">Tambah Siswa</button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">NIS</th>
                    <th class="px-4 py-3 text-left">Nama Siswa</th>
                    <th class="px-4 py-3 text-left">Rombel</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($students as $student)
                    <tr>
                        <td class="px-4 py-2.5 font-mono text-xs">{{ $student->student_no }}</td>
                        <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $student->name }}</td>
                        <td class="px-4 py-2.5">{{ $student->classGroup?->name }}</td>
                        <td class="px-4 py-2.5 text-right">
                            <form method="POST" action="{{ route('admin.students.destroy', $student) }}" class="inline">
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
<div class="mt-4">{{ $students->links() }}</div>
@endsection
