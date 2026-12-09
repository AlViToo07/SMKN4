@extends('layouts.app')

@section('title', 'Manajemen Akun & Peran')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Manajemen Akun &amp; Peran Pengguna"
    subtitle="Peran admin, waka_kurikulum, dan kepsek ditetapkan secara manual. Peran guru disinkronkan otomatis saat akun terhubung ke profil guru aktif." />

<x-card title="Buat Akun Pengguna Baru" class="mb-6">
    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <x-field label="Nama Lengkap" for="u-name" name="name" :required="true">
                <x-input id="u-name" name="name" placeholder="Nama lengkap pengguna" required />
            </x-field>

            <x-field label="Email Login" for="u-email" name="email" :required="true">
                <x-input id="u-email" type="email" name="email" placeholder="nama@smkn4.sch.id" required />
            </x-field>

            <x-field label="Kata Sandi Awal" for="u-pass" name="password" :required="true">
                <x-input id="u-pass" type="password" name="password" placeholder="Minimal 6 karakter" required />
            </x-field>

            <x-field label="Hubungkan Profil Guru" for="u-teacher" name="teacher_id" :optional="true">
                <x-select id="u-teacher" name="teacher_id">
                    <option value="">-- Tanpa Profil Guru --</option>
                    @foreach ($unlinkedTeachers as $t)
                        <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->employee_no }})</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div class="pt-3 border-t border-n-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-n-800">
                <span class="font-semibold text-n-600">Peran Manual:</span>
                <label class="inline-flex items-center gap-2 min-h-9 cursor-pointer">
                    <input type="checkbox" name="manual_roles[]" value="admin" class="size-4 rounded border-n-400 text-brand-700">
                    <span>Admin</span>
                </label>
                <label class="inline-flex items-center gap-2 min-h-9 cursor-pointer">
                    <input type="checkbox" name="manual_roles[]" value="waka_kurikulum" class="size-4 rounded border-n-400 text-brand-700">
                    <span>Waka Kurikulum</span>
                </label>
                <label class="inline-flex items-center gap-2 min-h-9 cursor-pointer">
                    <input type="checkbox" name="manual_roles[]" value="kepsek" class="size-4 rounded border-n-400 text-brand-700">
                    <span>Kepala Sekolah</span>
                </label>
            </div>

            <x-button type="submit" variant="primary" icon="plus">Buat Akun</x-button>
        </div>
    </form>
</x-card>

<x-table caption="Daftar akun dan peran pengguna SIMPJ">
    <thead class="bg-n-50 text-xs font-semibold uppercase tracking-wide text-n-600">
        <tr>
            <th scope="col" class="px-5 py-3">Pengguna &amp; Status</th>
            <th scope="col" class="px-5 py-3">Profil Guru (Peran Otomatis)</th>
            <th scope="col" class="px-5 py-3">Peran Aktif Saat Ini</th>
            <th scope="col" class="px-5 py-3">Login Terakhir</th>
            <th scope="col" class="px-5 py-3 text-right">Pengaturan Peran Manual &amp; Aktivasi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200">
        @foreach ($users as $u)
            <tr class="hover:bg-n-50/70 transition-colors {{ ! $u->is_active ? 'bg-n-100/60 opacity-80' : '' }}">
                <td class="px-5 py-3.5">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-n-900">{{ $u->name }}</span>
                        @if (! $u->is_active)
                            <x-status-badge status="inactive">Nonaktif</x-status-badge>
                        @endif
                    </div>
                    <div class="text-xs text-n-500">{{ $u->email }}</div>
                </td>
                <td class="px-5 py-3.5 text-xs">
                    @if ($u->teacher)
                        <div class="font-medium text-n-900">{{ $u->teacher->name }}</div>
                        <div class="text-n-500 font-mono">{{ $u->teacher->employee_no }}</div>
                    @else
                        <span class="text-n-400">—</span>
                    @endif
                </td>
                <td class="px-5 py-3.5">
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($u->getRoleNames() as $role)
                            @if ($role === 'guru')
                                <x-status-badge tone="ok" icon="lock">guru (otomatis)</x-status-badge>
                            @else
                                <x-status-badge tone="brand">{{ $role }}</x-status-badge>
                            @endif
                        @empty
                            <x-status-badge tone="neutral">Tanpa Peran</x-status-badge>
                        @endforelse
                    </div>
                </td>
                <td class="px-5 py-3.5 text-xs text-n-600 num-tabular">
                    {{ $u->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}
                </td>
                <td class="px-5 py-3.5 text-right">
                    <form method="POST" action="{{ route('admin.users.update', $u) }}" class="inline-flex flex-wrap items-center justify-end gap-3 text-xs">
                        @csrf @method('PUT')
                        <input type="hidden" name="name" value="{{ $u->name }}">
                        <input type="hidden" name="email" value="{{ $u->email }}">

                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="manual_roles[]" value="admin" @checked($u->hasRole('admin')) class="size-4 rounded border-n-400 text-brand-700">
                            <span>admin</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="manual_roles[]" value="waka_kurikulum" @checked($u->hasRole('waka_kurikulum')) class="size-4 rounded border-n-400 text-brand-700">
                            <span>waka_kurikulum</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="manual_roles[]" value="kepsek" @checked($u->hasRole('kepsek')) class="size-4 rounded border-n-400 text-brand-700">
                            <span>kepsek</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer border-l border-n-300 pl-3 font-semibold text-n-800">
                            <input type="checkbox" name="is_active" value="1" @checked($u->is_active) class="size-4 rounded border-n-400 text-ok-700">
                            <span>Aktif</span>
                        </label>
                        <x-button type="submit" size="sm" variant="secondary">Simpan</x-button>
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</x-table>

<x-pagination :paginator="$users" />
@endsection
