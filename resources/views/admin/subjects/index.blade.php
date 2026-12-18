@extends('layouts.app')

@section('title', 'Mata Pelajaran')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Master Mata Pelajaran"
    breadcrumb="Mata Pelajaran"
    subtitle="Kelola daftar mata pelajaran umum (semua jurusan) maupun kejuruan per tingkat.">
    <x-slot:actions>
        <form method="GET" action="{{ route('admin.subjects.index') }}" class="flex flex-wrap items-center gap-2">
            <label for="sub-search" class="sr-only">Cari mata pelajaran</label>
            <x-input id="sub-search" name="q" value="{{ $search ?? '' }}" placeholder="Cari nama mapel..." class="!w-48" />
            <x-button type="submit" variant="secondary" size="sm" icon="search">Cari</x-button>
            @if (! empty($search))
                <x-button variant="ghost" size="sm" :href="route('admin.subjects.index')">Reset</x-button>
            @endif
        </form>
    </x-slot:actions>
</x-page-header>

<x-card title="Tambah Mata Pelajaran" class="mb-6">
    <form method="POST" action="{{ route('admin.subjects.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
        @csrf
        <div class="sm:col-span-2 lg:col-span-6">
            <x-field label="Nama Mata Pelajaran" for="sub-name" name="name" :required="true">
                <x-input id="sub-name" name="name" placeholder="Contoh: Pemrograman Web" required />
            </x-field>
        </div>

        <div class="sm:col-span-2 lg:col-span-6">
            <x-field label="Program Keahlian" for="sub-prog" name="program_id">
                <x-select id="sub-prog" name="program_id">
                    <option value="">-- Mapel Umum (Semua Program) --</option>
                    @foreach ($programs as $p)
                        <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div class="lg:col-span-4">
            <x-field label="Kelompok" for="sub-group" name="group_type" :required="true">
                <x-select id="sub-group" name="group_type" required>
                    @foreach ($groupTypes as $gt)
                        <option value="{{ $gt }}">{{ ucfirst($gt) }}</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div class="lg:col-span-4">
            <x-field label="Tingkat" for="sub-grade" name="grade" :required="true">
                <x-select id="sub-grade" name="grade" required>
                    <option value="10">Tingkat 10</option>
                    <option value="11">Tingkat 11</option>
                    <option value="12">Tingkat 12</option>
                </x-select>
            </x-field>
        </div>

        <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
            <x-button type="submit" variant="primary" icon="plus" class="w-full">Simpan Mapel</x-button>
        </div>
    </form>
</x-card>

<x-table caption="Daftar mata pelajaran">
    <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
        <tr>
            <th scope="col" class="px-5 py-3.5">Nama Mata Pelajaran</th>
            <th scope="col" class="px-5 py-3.5">Program</th>
            <th scope="col" class="px-5 py-3.5">Kelompok</th>
            <th scope="col" class="px-5 py-3.5">Tingkat</th>
            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200">
        @forelse ($subjects as $sub)
            <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                <td class="px-5 py-4 font-semibold text-n-900">{{ $sub->name }}</td>
                <td class="px-5 py-4">
                    @if ($sub->program)
                        <x-status-badge tone="brand">{{ $sub->program->code }}</x-status-badge>
                    @else
                        <x-status-badge tone="neutral">Umum</x-status-badge>
                    @endif
                </td>
                <td class="px-5 py-4 text-sm font-semibold text-n-700">{{ ucfirst($sub->group_type) }}</td>
                <td class="px-5 py-4 text-n-800 num-tabular">Kelas {{ $sub->grade }}</td>
                <td class="px-5 py-4 text-right space-y-2">
                    <details class="inline-block text-left">
                        <summary class="min-h-10 px-3 py-1.5 inline-flex items-center rounded-lg border border-n-300 bg-surface text-sm font-semibold text-n-800 hover:bg-n-50 cursor-pointer">
                            Edit
                        </summary>
                        <form method="POST" action="{{ route('admin.subjects.update', $sub) }}" class="mt-2 p-3 rounded-lg border border-n-200 bg-n-50 space-y-2 min-w-64">
                            @csrf @method('PUT')
                            <x-input name="name" value="{{ $sub->name }}" required aria-label="Nama mata pelajaran" />
                            <x-select name="program_id">
                                <option value="">-- Umum --</option>
                                @foreach ($programs as $p)
                                    <option value="{{ $p->id }}" @selected($sub->program_id === $p->id)>{{ $p->code }} — {{ $p->name }}</option>
                                @endforeach
                            </x-select>
                            <div class="grid grid-cols-2 gap-2">
                                <x-select name="group_type" required>
                                    @foreach ($groupTypes as $gt)
                                        <option value="{{ $gt }}" @selected($sub->group_type === $gt)>{{ ucfirst($gt) }}</option>
                                    @endforeach
                                </x-select>
                                <x-select name="grade" required>
                                    <option value="10" @selected($sub->grade === 10)>Kelas 10</option>
                                    <option value="11" @selected($sub->grade === 11)>Kelas 11</option>
                                    <option value="12" @selected($sub->grade === 12)>Kelas 12</option>
                                </x-select>
                            </div>
                            <x-button type="submit" size="sm" variant="primary" class="w-full">Simpan Mapel</x-button>
                        </form>
                    </details>
                    <button type="button"
                        onclick="openConfirmModal({
                            formId: 'del-sub-{{ $sub->id }}',
                            title: 'Nonaktifkan Mata Pelajaran',
                            summary: '{{ $sub->name }} (Kelas {{ $sub->grade }})',
                            message: 'Mata pelajaran akan dinonaktifkan (soft delete) tanpa mengubah riwayat jurnal terdahulu.',
                            submitLabel: 'Ya, Nonaktifkan',
                            variant: 'danger',
                            showNote: false
                        })"
                        class="min-h-10 px-3 py-1.5 rounded-lg text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                        Hapus
                    </button>
                    <form id="del-sub-{{ $sub->id }}" method="POST" action="{{ route('admin.subjects.destroy', $sub) }}" class="hidden">
                        @csrf @method('DELETE')
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state icon="book" title="Belum ada mata pelajaran" />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-table>

<x-pagination :paginator="$subjects" />

@if (($trashedSubjects ?? collect())->isNotEmpty())
    <x-card class="mt-6" title="Arsip Mata Pelajaran Dinonaktifkan ({{ $trashedSubjects->count() }})">
        <div class="divide-y divide-n-200 text-sm">
            @foreach ($trashedSubjects as $ts)
                <div class="py-2.5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <strong class="text-n-900">{{ $ts->name }}</strong>
                        <span class="text-n-600">(Kelas {{ $ts->grade }} · {{ $ts->program?->code ?? 'Umum' }})</span>
                    </div>
                    <form method="POST" action="{{ route('admin.subjects.restore', $ts->id) }}">
                        @csrf
                        <x-button type="submit" size="sm" variant="secondary" icon="undo">Pulihkan</x-button>
                    </form>
                </div>
            @endforeach
        </div>
    </x-card>
@endif
@endsection
