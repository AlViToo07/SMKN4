@extends('layouts.app')

@section('title', 'Mata Pelajaran')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Mata Pelajaran</h1>
    <p class="text-sm text-slate-500">Mapel umum memiliki <code>program_id = NULL</code> dengan keunikan dijaga kolom generated <code>program_key</code>.</p>
</div>

<div class="bg-white border border-slate-200 rounded-xl p-5 mb-6">
    <h2 class="font-semibold text-slate-900 mb-3">Tambah Mata Pelajaran</h2>
    <form method="POST" action="{{ route('admin.subjects.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-sm">
        @csrf
        <input type="text" name="name" placeholder="Nama Mapel *" required class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2">
        <select name="program_id" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">-- Mapel Umum (Semua Program) --</option>
            @foreach ($programs as $p)
                <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
            @endforeach
        </select>
        <select name="group_type" required class="rounded-lg border border-slate-300 px-3 py-2">
            @foreach ($groupTypes as $gt)
                <option value="{{ $gt }}">{{ ucfirst($gt) }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <select name="grade" required class="w-24 rounded-lg border border-slate-300 px-3 py-2">
                <option value="10">10</option>
                <option value="11">11</option>
                <option value="12">12</option>
            </select>
            <button type="submit" class="flex-1 px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold cursor-pointer">Simpan</button>
        </div>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Nama Mapel</th>
                    <th class="px-4 py-3 text-left">Program</th>
                    <th class="px-4 py-3 text-left">Kelompok</th>
                    <th class="px-4 py-3 text-left">Tingkat</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($subjects as $sub)
                    <tr>
                        <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $sub->name }}</td>
                        <td class="px-4 py-2.5">{{ $sub->program ? $sub->program->code : 'Umum' }}</td>
                        <td class="px-4 py-2.5 text-xs uppercase">{{ $sub->group_type }}</td>
                        <td class="px-4 py-2.5">{{ $sub->grade }}</td>
                        <td class="px-4 py-2.5 text-right">
                            <form method="POST" action="{{ route('admin.subjects.destroy', $sub) }}" class="inline">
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
<div class="mt-4">{{ $subjects->links() }}</div>
@endsection
