@extends('layouts.app')

@section('title', 'Akun & Peran Pengguna')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Manajemen Akun &amp; Peran</h1>
    <p class="text-sm text-slate-500">Peran <code>admin</code> dan <code>waka_kepsek</code> ditetapkan manual. Peran <code>guru</code> dan <code>wali_kelas</code> dikelola otomatis.</p>
</div>

<div class="bg-white border border-slate-200 rounded-xl p-5 mb-6">
    <h2 class="font-semibold text-slate-900 mb-3">Buat Akun Baru</h2>
    <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-sm">
        @csrf
        <input type="text" name="name" placeholder="Nama *" required class="rounded-lg border border-slate-300 px-3 py-2">
        <input type="email" name="email" placeholder="Email *" required class="rounded-lg border border-slate-300 px-3 py-2">
        <input type="password" name="password" placeholder="Password *" required class="rounded-lg border border-slate-300 px-3 py-2">
        <select name="teacher_id" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">-- Hubungkan Guru (Opsional) --</option>
            @foreach ($unlinkedTeachers as $t)
                <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->employee_no }})</option>
            @endforeach
        </select>
        <div class="flex items-center justify-between gap-2">
            <div class="flex gap-2 text-xs">
                <label class="inline-flex items-center gap-1"><input type="checkbox" name="manual_roles[]" value="admin"> Admin</label>
                <label class="inline-flex items-center gap-1"><input type="checkbox" name="manual_roles[]" value="waka_kepsek"> Waka</label>
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold cursor-pointer">Buat</button>
        </div>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Nama / Email</th>
                    <th class="px-4 py-3 text-left">Profil Guru</th>
                    <th class="px-4 py-3 text-left">Peran Saat Ini</th>
                    <th class="px-4 py-3 text-left">Login Terakhir</th>
                    <th class="px-4 py-3 text-right">Ubah Peran Manual &amp; Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $u)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                            <div class="text-xs text-slate-500">{{ $u->email }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ $u->teacher?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @foreach ($u->getRoleNames() as $role)
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-indigo-50 text-indigo-700">{{ $role }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $u->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.users.update', $u) }}" class="inline-flex flex-wrap items-center gap-2 text-xs">
                                @csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $u->name }}">
                                <input type="hidden" name="email" value="{{ $u->email }}">
                                <label class="inline-flex items-center gap-1"><input type="checkbox" name="manual_roles[]" value="admin" @checked($u->hasRole('admin'))> admin</label>
                                <label class="inline-flex items-center gap-1"><input type="checkbox" name="manual_roles[]" value="waka_kepsek" @checked($u->hasRole('waka_kepsek'))> waka_kepsek</label>
                                <label class="inline-flex items-center gap-1"><input type="checkbox" name="is_active" value="1" @checked($u->is_active)> Aktif</label>
                                <button type="submit" class="px-2.5 py-1 rounded bg-slate-800 text-white font-semibold cursor-pointer">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
