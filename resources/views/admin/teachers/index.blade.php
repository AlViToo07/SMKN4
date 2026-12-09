@extends('layouts.app')

@section('title', 'Master Data Guru')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Data Guru</h1>
        <p class="text-sm text-slate-500">Menghubungkan guru ke akun User otomatis memberikan peran <code>guru</code>.</p>
    </div>
    <form method="GET" action="{{ route('admin.teachers.index') }}" class="flex gap-2">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / NIP..." class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium cursor-pointer">Cari</button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl p-5 mb-6">
    <h2 class="font-semibold text-slate-900 mb-3">Tambah Guru</h2>
    <form method="POST" action="{{ route('admin.teachers.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3 text-sm">
        @csrf
        <input type="text" name="employee_no" placeholder="NIP / NUPTK *" required class="rounded-lg border border-slate-300 px-3 py-2">
        <input type="text" name="name" placeholder="Nama Lengkap *" required class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2">
        <input type="email" name="email" placeholder="Email" class="rounded-lg border border-slate-300 px-3 py-2">
        <input type="text" name="phone" placeholder="No. HP" class="rounded-lg border border-slate-300 px-3 py-2">
        <select name="user_id" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">-- Tanpa Akun --</option>
            @foreach ($availableUsers as $u)
                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
            @endforeach
        </select>
        <div class="sm:col-span-6 flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="create_account" value="1"> Buat akun login baru otomatis (menggunakan email di atas, password default: <code>password123</code>)
            </label>
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold cursor-pointer">Simpan Guru</button>
        </div>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">NIP / Kode</th>
                    <th class="px-4 py-3 text-left">Nama Guru</th>
                    <th class="px-4 py-3 text-left">Email / HP</th>
                    <th class="px-4 py-3 text-left">Akun Login</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($teachers as $teacher)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $teacher->employee_no }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $teacher->name }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $teacher->email ?: '—' }} / {{ $teacher->phone ?: '—' }}</td>
                        <td class="px-4 py-3 text-xs">
                            @if ($teacher->user)
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">{{ $teacher->user->email }}</span>
                            @else
                                <span class="text-slate-400">Belum terhubung</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" class="inline">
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
<div class="mt-4">{{ $teachers->links() }}</div>
@endsection
