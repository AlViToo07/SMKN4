@extends('layouts.app')

@section('title', 'Rombongan Belajar')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Rombongan Belajar (Kelas & Jurusan)"
    breadcrumb="Rombel"
    subtitle="Daftar rombel aktif per tahun ajaran beserta Guru Wali untuk keperluan jadwal blok dan pembinaan Perwalian.">
    <x-slot:actions>
        <form method="GET" action="{{ route('admin.class-groups.index') }}" class="flex flex-wrap items-center gap-2">
            <label for="cg-search" class="sr-only">Cari nama rombel</label>
            <x-input id="cg-search" name="q" value="{{ $search ?? '' }}" placeholder="Cari nama rombel..." class="!w-48" />
            <x-button type="submit" variant="secondary" size="sm" icon="search">Cari</x-button>
            @if (! empty($search))
                <x-button variant="ghost" size="sm" :href="route('admin.class-groups.index')">Reset</x-button>
            @endif
        </form>
    </x-slot:actions>
</x-page-header>

<x-card title="Tambah Rombongan Belajar" class="mb-6">
    <form method="POST" action="{{ route('admin.class-groups.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
        @csrf
        <div class="lg:col-span-3">
            <x-field label="Tahun Ajaran" for="cg-ay" name="academic_year_id" :required="true">
                <x-select id="cg-ay" name="academic_year_id" required>
                    @foreach ($academicYears as $ay)
                        <option value="{{ $ay->id }}" @selected($ay->is_current)>{{ $ay->name }}</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div class="lg:col-span-4">
            <x-field label="Program Keahlian" for="cg-prog" name="program_id" :required="true">
                <x-select id="cg-prog" name="program_id" required>
                    @foreach ($programs as $p)
                        <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div class="lg:col-span-2">
            <x-field label="Tingkat" for="cg-grade" name="grade" :required="true">
                <x-select id="cg-grade" name="grade" required>
                    <option value="10">Tingkat 10</option>
                    <option value="11">Tingkat 11</option>
                    <option value="12">Tingkat 12</option>
                </x-select>
            </x-field>
        </div>

        <div class="lg:col-span-3">
            <x-field label="Nama Rombel" for="cg-name" name="name" :required="true">
                <x-input id="cg-name" name="name" placeholder="Contoh: XI TKJ 2" required />
            </x-field>
        </div>

        <div class="sm:col-span-2 lg:col-span-8">
            <x-field label="Guru Wali (Perwalian)" for="cg-homeroom" name="homeroom_teacher_id" :optional="true">
                <x-select id="cg-homeroom" name="homeroom_teacher_id">
                    <option value="">-- Belum Ditetapkan --</option>
                    @foreach ($teachers as $t)
                        <option value="{{ $t->id }}" @selected(old('homeroom_teacher_id') == $t->id)>{{ $t->name }}</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
            <x-button type="submit" variant="primary" icon="plus" class="w-full">Tambah Rombel</x-button>
        </div>
    </form>
</x-card>

<x-table caption="Daftar rombongan belajar dan guru wali">
    <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
        <tr>
            <th scope="col" class="px-5 py-3.5">Tahun Ajaran</th>
            <th scope="col" class="px-5 py-3.5">Rombel</th>
            <th scope="col" class="px-5 py-3.5">Program Keahlian</th>
            <th scope="col" class="px-5 py-3.5">Tingkat</th>
            <th scope="col" class="px-5 py-3.5">Guru Wali (Untuk Jadwal Perwalian)</th>
            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200">
        @forelse ($classGroups as $cg)
            <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                <td class="px-5 py-4 text-sm text-n-700 num-tabular">{{ $cg->academicYear->name }}</td>
                <td class="px-5 py-4 font-semibold text-n-900">{{ $cg->name }}</td>
                <td class="px-5 py-4 text-n-800">
                    <span class="inline-flex items-center rounded bg-brand-50 border border-brand-200 px-2.5 py-0.5 font-mono text-sm font-bold text-brand-900 mr-2">{{ $cg->program->code }}</span>
                    <span>{{ $cg->program->name }}</span>
                </td>
                <td class="px-5 py-4 text-n-800 num-tabular">Kelas {{ $cg->grade }}</td>
                <td class="px-5 py-4">
                    <form method="POST" action="{{ route('admin.class-groups.update', $cg) }}" class="flex flex-wrap items-center gap-2">
                        @csrf @method('PUT')
                        <select name="homeroom_teacher_id" aria-label="Pilih guru wali untuk {{ $cg->name }}"
                            class="min-h-10 rounded-lg border-[1.5px] border-n-400 bg-surface px-3 py-1.5 text-sm text-n-900">
                            <option value="">-- Tanpa Guru Wali --</option>
                            @foreach ($teachers as $t)
                                <option value="{{ $t->id }}" @selected($cg->homeroom_teacher_id === $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                        <x-button type="submit" size="sm" variant="secondary">Simpan Wali</x-button>
                    </form>
                </td>
                <td class="px-5 py-4 text-right space-y-2">
                    <details class="inline-block text-left">
                        <summary class="min-h-10 px-3 py-1.5 inline-flex items-center rounded-lg border border-n-300 bg-surface text-sm font-semibold text-n-800 hover:bg-n-50 cursor-pointer">
                            Edit Rombel
                        </summary>
                        <form method="POST" action="{{ route('admin.class-groups.update', $cg) }}" class="mt-2 p-3 rounded-lg border border-n-200 bg-n-50 space-y-2 min-w-64">
                            @csrf @method('PUT')
                            <input type="hidden" name="active_submitted" value="1">
                            <x-input name="name" value="{{ $cg->name }}" required aria-label="Nama rombel" />
                            <div class="grid grid-cols-2 gap-2">
                                <x-select name="grade" required>
                                    <option value="10" @selected($cg->grade === 10)>Tingkat 10</option>
                                    <option value="11" @selected($cg->grade === 11)>Tingkat 11</option>
                                    <option value="12" @selected($cg->grade === 12)>Tingkat 12</option>
                                </x-select>
                                <x-select name="program_id" required>
                                    @foreach ($programs as $p)
                                        <option value="{{ $p->id }}" @selected($cg->program_id === $p->id)>{{ $p->code }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-n-800">
                                <input type="checkbox" name="active" value="1" @checked($cg->active)> Aktif
                            </label>
                            <x-button type="submit" size="sm" variant="primary" class="w-full">Simpan Perubahan</x-button>
                        </form>
                    </details>
                    <button type="button"
                        onclick="openConfirmModal({
                            formId: 'del-cg-{{ $cg->id }}',
                            title: 'Nonaktifkan Rombongan Belajar',
                            summary: '{{ $cg->name }} ({{ $cg->program->code }})',
                            message: 'Rombel akan dinonaktifkan (soft delete) tanpa menghapus riwayat jurnal pembelajaran kelas ini.',
                            submitLabel: 'Ya, Nonaktifkan',
                            variant: 'danger',
                            showNote: false
                        })"
                        class="min-h-10 px-3 py-1.5 rounded-lg text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                        Hapus
                    </button>
                    <form id="del-cg-{{ $cg->id }}" method="POST" action="{{ route('admin.class-groups.destroy', $cg) }}" class="hidden">
                        @csrf @method('DELETE')
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-empty-state icon="db" title="Belum ada rombongan belajar" />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-table>

<x-pagination :paginator="$classGroups" />

@if (($trashedClassGroups ?? collect())->isNotEmpty())
    <x-card class="mt-6" title="Arsip Rombel Dinonaktifkan ({{ $trashedClassGroups->count() }})">
        <div class="divide-y divide-n-200 text-sm">
            @foreach ($trashedClassGroups as $tcg)
                <div class="py-2.5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <strong class="text-n-900">{{ $tcg->name }}</strong>
                        <span class="text-n-600">({{ $tcg->program?->code }} · {{ $tcg->academicYear?->name }})</span>
                    </div>
                    <form method="POST" action="{{ route('admin.class-groups.restore', $tcg->id) }}">
                        @csrf
                        <x-button type="submit" size="sm" variant="secondary" icon="undo">Pulihkan</x-button>
                    </form>
                </div>
            @endforeach
        </div>
    </x-card>
@endif
@endsection
