@extends('layouts.app')

@section('title', 'Rombongan Belajar')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Rombongan Belajar (Kelas &amp; Jurusan)"
    subtitle="Daftar rombel aktif per tahun ajaran yang digunakan dalam jadwal blok dan pengisian jurnal pembelajaran." />

<x-card title="Tambah Rombongan Belajar" class="mb-6">
    <form method="POST" action="{{ route('admin.class-groups.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        @csrf
        <x-field label="Tahun Ajaran" for="cg-ay" name="academic_year_id" :required="true">
            <x-select id="cg-ay" name="academic_year_id" required>
                @foreach ($academicYears as $ay)
                    <option value="{{ $ay->id }}" @selected($ay->is_current)>{{ $ay->name }}</option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Program Keahlian" for="cg-prog" name="program_id" :required="true">
            <x-select id="cg-prog" name="program_id" required>
                @foreach ($programs as $p)
                    <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Tingkat" for="cg-grade" name="grade" :required="true">
            <x-select id="cg-grade" name="grade" required>
                <option value="10">Tingkat 10</option>
                <option value="11">Tingkat 11</option>
                <option value="12">Tingkat 12</option>
            </x-select>
        </x-field>

        <x-field label="Nama Rombel" for="cg-name" name="name" :required="true">
            <x-input id="cg-name" name="name" placeholder="Contoh: XI TKJ 2" required />
        </x-field>

        <div>
            <x-button type="submit" variant="primary" icon="plus" class="w-full">Tambah Rombel</x-button>
        </div>
    </form>
</x-card>

<x-table caption="Daftar rombongan belajar">
    <thead class="bg-n-50 text-xs font-semibold uppercase tracking-wide text-n-600">
        <tr>
            <th scope="col" class="px-5 py-3">Tahun Ajaran</th>
            <th scope="col" class="px-5 py-3">Rombel</th>
            <th scope="col" class="px-5 py-3">Program Keahlian</th>
            <th scope="col" class="px-5 py-3">Tingkat</th>
            <th scope="col" class="px-5 py-3 text-right">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200">
        @forelse ($classGroups as $cg)
            <tr class="hover:bg-n-50/70 transition-colors">
                <td class="px-5 py-3.5 text-xs text-n-600 num-tabular">{{ $cg->academicYear->name }}</td>
                <td class="px-5 py-3.5 font-semibold text-n-900">{{ $cg->name }}</td>
                <td class="px-5 py-3.5 text-n-700">
                    <span class="inline-flex items-center rounded bg-brand-50 border border-brand-100 px-2 py-0.5 font-mono text-xs font-bold text-brand-800 mr-1.5">{{ $cg->program->code }}</span>
                    <span>{{ $cg->program->name }}</span>
                </td>
                <td class="px-5 py-3.5 text-n-700 num-tabular">Kelas {{ $cg->grade }}</td>
                <td class="px-5 py-3.5 text-right">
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
                        class="min-h-9 px-3 py-1.5 rounded-lg text-xs font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                        Hapus
                    </button>
                    <form id="del-cg-{{ $cg->id }}" method="POST" action="{{ route('admin.class-groups.destroy', $cg) }}" class="hidden">
                        @csrf @method('DELETE')
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state icon="db" title="Belum ada rombongan belajar" />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-table>

<x-pagination :paginator="$classGroups" />
@endsection
