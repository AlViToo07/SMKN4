@extends('layouts.app')

@section('title', 'Master Data Guru')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Master Data Guru"
    breadcrumb="Data Guru"
    subtitle="Menghubungkan profil guru ke akun pengguna aktif otomatis menetapkan peran guru pengajar.">
    <x-slot:actions>
        <form method="GET" action="{{ route('admin.teachers.index') }}" class="flex flex-wrap items-center gap-2.5">
            <label for="teacher-search" class="sr-only">Cari nama atau NIP guru</label>
            <x-input id="teacher-search" name="q" value="{{ $search }}" placeholder="Cari nama atau NIP..." class="!w-56" />
            <x-button type="submit" variant="secondary" icon="search">Cari</x-button>
        </form>
    </x-slot:actions>
</x-page-header>

<x-card title="Tambah Data Guru" class="mb-6">
    <form method="POST" action="{{ route('admin.teachers.store') }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
            <x-field label="NIP / Kode Guru" for="t-nip" name="employee_no" :required="true">
                <x-input id="t-nip" name="employee_no" placeholder="NIP / NUPTK" required />
            </x-field>

            <div class="lg:col-span-2">
                <x-field label="Nama Lengkap &amp; Gelar" for="t-name" name="name" :required="true">
                    <x-input id="t-name" name="name" placeholder="Contoh: Budi Santoso, S.Pd" required />
                </x-field>
            </div>

            <x-field label="Email" for="t-email" name="email" :optional="true">
                <x-input id="t-email" type="email" name="email" placeholder="nama@smkn4.sch.id" />
            </x-field>

            <x-field label="No. HP" for="t-phone" name="phone" :optional="true">
                <x-input id="t-phone" name="phone" placeholder="08..." />
            </x-field>

            <x-field label="Hubungkan ke Akun" for="t-user" name="user_id" :optional="true">
                <x-select id="t-user" name="user_id">
                    <option value="">-- Tanpa Akun --</option>
                    @foreach ($availableUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div class="pt-3 border-t border-n-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2.5 min-h-11 text-sm text-n-800 cursor-pointer">
                <input type="checkbox" name="create_account" value="1" class="size-5 rounded border-n-400 text-brand-700">
                <span>Buat akun login baru otomatis (memakai email di atas, kata sandi awal: <code class="font-mono bg-n-100 px-2 py-0.5 rounded">password123</code>)</span>
            </label>
            <x-button type="submit" variant="primary" icon="plus">Simpan Guru</x-button>
        </div>
    </form>
</x-card>

<x-table caption="Daftar guru SMKN 4">
    <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
        <tr>
            <th scope="col" class="px-5 py-3.5">NIP / Kode</th>
            <th scope="col" class="px-5 py-3.5">Nama Guru</th>
            <th scope="col" class="px-5 py-3.5">Kontak</th>
            <th scope="col" class="px-5 py-3.5">Akun Login &amp; Peran</th>
            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200">
        @forelse ($teachers as $teacher)
            <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                <td class="px-5 py-4 font-mono text-sm text-n-800 num-tabular">{{ $teacher->employee_no }}</td>
                <td class="px-5 py-4 font-semibold text-n-900">{{ $teacher->name }}</td>
                <td class="px-5 py-4 text-sm text-n-700">
                    <div>{{ $teacher->email ?: '—' }}</div>
                    <div class="text-n-600">{{ $teacher->phone ?: '—' }}</div>
                </td>
                <td class="px-5 py-4">
                    @if ($teacher->user)
                        <x-status-badge tone="ok" icon="check-circle">{{ $teacher->user->email }}</x-status-badge>
                    @else
                        <x-status-badge tone="neutral" icon="clock">Belum terhubung</x-status-badge>
                    @endif
                </td>
                <td class="px-5 py-4 text-right">
                    <button type="button"
                        onclick="openConfirmModal({
                            formId: 'del-teacher-{{ $teacher->id }}',
                            title: 'Nonaktifkan Data Guru',
                            summary: '{{ $teacher->name }} ({{ $teacher->employee_no }})',
                            message: 'Data guru akan dihapus sementara (soft delete) dan arsip jurnal lama tetap aman.',
                            submitLabel: 'Ya, Nonaktifkan',
                            variant: 'danger',
                            showNote: false
                        })"
                        class="min-h-10 px-3 py-1.5 rounded-lg text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                        Hapus
                    </button>
                    <form id="del-teacher-{{ $teacher->id }}" method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" class="hidden">
                        @csrf @method('DELETE')
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state icon="users" title="Data guru tidak ditemukan" description="Coba ubah kata kunci pencarian atau tambahkan data guru baru." />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-table>

<x-pagination :paginator="$teachers" />
@endsection
