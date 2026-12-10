@extends('layouts.app')

@section('title', 'Jadwal Blok Pembelajaran')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Jadwal Blok Pembelajaran"
    breadcrumb="Jadwal Blok"
    subtitle="Sistem memblokir jadwal bentrok rombel atau guru yang sama, sedangkan kesamaan ruang hanya memunculkan peringatan non-blokir." />

{{-- Pembeda Visual Bentrok: Blokir (Merah) vs Peringatan Ruang (Kuning) --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
    <div class="rounded-[12px] border border-danger-600/25 bg-danger-50 px-4 py-3.5 text-sm text-danger-800 flex items-start gap-2.5 leading-relaxed">
        <x-icon name="x-circle" class="size-5 shrink-0 mt-0.5 text-danger-700" />
        <div><strong>Bentrok Diblokir (Merah):</strong> Satu rombel atau satu guru tidak dapat memiliki dua jadwal yang waktunya beririsan di hari yang sama.</div>
    </div>
    <div class="rounded-[12px] border border-warn-600/30 bg-warn-50 px-4 py-3.5 text-sm text-warn-800 flex items-start gap-2.5 leading-relaxed">
        <x-icon name="warn" class="size-5 shrink-0 mt-0.5 text-warn-700" />
        <div><strong>Peringatan Ruang (Kuning Non-Blokir):</strong> Penggunaan ruang/bengkel yang sama pada jam beririsan tetap diizinkan dan disimpan dengan catatan peringatan.</div>
    </div>
</div>

<x-filter-bar>
    <form method="GET" action="{{ route('admin.schedules.index') }}" class="flex flex-wrap items-center gap-3">
        <div class="min-w-[210px]">
            <label for="filter-semester" class="sr-only">Filter semester</label>
            <x-select id="filter-semester" name="semester_id">
                @foreach ($semesters as $sem)
                    <option value="{{ $sem->id }}" @selected($selectedSemesterId === $sem->id)>{{ $sem->academicYear->name }} - {{ $sem->name }}</option>
                @endforeach
            </x-select>
        </div>

        <div class="min-w-[190px]">
            <label for="filter-class-group" class="sr-only">Filter rombel</label>
            <x-select id="filter-class-group" name="class_group_id">
                <option value="">Semua Rombel</option>
                @foreach ($classGroups as $cg)
                    <option value="{{ $cg->id }}" @selected((string) $selectedClassGroupId === (string) $cg->id)>{{ $cg->name }}</option>
                @endforeach
            </x-select>
        </div>

        <label class="min-h-12 md:min-h-11 inline-flex items-center gap-2.5 rounded-[10px] border-[1.5px] border-n-400 bg-surface px-3.5 py-2 text-sm font-semibold text-n-900 cursor-pointer">
            <input type="checkbox" name="without_teacher" value="1" @checked($onlyWithoutTeacher) class="size-5 rounded border-n-400 text-brand-700">
            <span>Hanya Tanpa Guru</span>
        </label>

        <x-button type="submit" variant="secondary" icon="filter">Terapkan Filter</x-button>
    </form>
</x-filter-bar>

<x-card title="Tambah Jadwal Blok Baru" class="mb-6">
    <form method="POST" action="{{ route('admin.schedules.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
        @csrf
        <x-field label="Semester" for="sch-sem" name="semester_id" :required="true">
            <x-select id="sch-sem" name="semester_id" required>
                @foreach ($semesters as $sem)
                    <option value="{{ $sem->id }}" @selected(old('semester_id', $selectedSemesterId) == $sem->id)>{{ $sem->academicYear->name }} - {{ $sem->name }}</option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Rombel" for="sch-cg" name="class_group_id" :required="true">
            <x-select id="sch-cg" name="class_group_id" required>
                @foreach ($classGroups as $cg)
                    <option value="{{ $cg->id }}" @selected(old('class_group_id') == $cg->id)>{{ $cg->name }}</option>
                @endforeach
            </x-select>
        </x-field>

        <div class="lg:col-span-2">
            <x-field label="Mata Pelajaran" for="sch-sub" name="subject_id" :required="true">
                <x-select id="sch-sub" name="subject_id" required>
                    @foreach ($subjects as $sub)
                        <option value="{{ $sub->id }}" @selected(old('subject_id') == $sub->id)>{{ $sub->name }} (Kls {{ $sub->grade }} / {{ $sub->program?->code ?? 'Umum' }})</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div class="lg:col-span-2">
            <x-field label="Guru Pengampu" for="sch-teacher" name="teacher_id" :optional="true">
                <x-select id="sch-teacher" name="teacher_id">
                    <option value="">-- Belum Ada Guru (Opsional) --</option>
                    @foreach ($teachers as $t)
                        <option value="{{ $t->id }}" @selected(old('teacher_id') == $t->id)>{{ $t->name }}</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <x-field label="Hari" for="sch-day" name="day_of_week" :required="true">
            <x-select id="sch-day" name="day_of_week" required>
                @foreach ($dayNames as $num => $label)
                    <option value="{{ $num }}" @selected(old('day_of_week') == $num)>{{ $label }}</option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Jam Mulai" for="sch-ps" name="period_start" :required="true">
            <x-input id="sch-ps" type="number" name="period_start" min="1" max="15" value="{{ old('period_start', 1) }}" required />
        </x-field>

        <x-field label="Jam Selesai" for="sch-pe" name="period_end" :required="true">
            <x-input id="sch-pe" type="number" name="period_end" min="1" max="15" value="{{ old('period_end', 2) }}" required />
        </x-field>

        <x-field label="Waktu Mulai" for="sch-sa" name="starts_at" :required="true">
            <x-input id="sch-sa" type="time" name="starts_at" value="{{ old('starts_at', '07:00') }}" required />
        </x-field>

        <x-field label="Waktu Selesai" for="sch-ea" name="ends_at" :required="true">
            <x-input id="sch-ea" type="time" name="ends_at" value="{{ old('ends_at', '08:30') }}" required />
        </x-field>

        <x-field label="Ruang / Bengkel" for="sch-room" name="room" :optional="true">
            <x-input id="sch-room" name="room" value="{{ old('room') }}" placeholder="Contoh: Lab Komputer 1" />
        </x-field>

        <div class="sm:col-span-2 lg:col-span-6 flex justify-end pt-1">
            <x-button type="submit" variant="primary" icon="plus">Simpan Jadwal Blok</x-button>
        </div>
    </form>
</x-card>

<x-table caption="Daftar jadwal blok pembelajaran">
    <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
        <tr>
            <th scope="col" class="px-5 py-3.5">Hari &amp; Jam</th>
            <th scope="col" class="px-5 py-3.5">Rombel</th>
            <th scope="col" class="px-5 py-3.5">Mata Pelajaran</th>
            <th scope="col" class="px-5 py-3.5">Pengampu &amp; Ruang</th>
            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200">
        @forelse ($schedules as $sch)
            <tr class="hover:bg-brand-50/40 transition-colors duration-150 {{ $sch->teacher_id === null ? 'bg-danger-50/35' : '' }}">
                <td class="px-5 py-4 num-tabular">
                    <div class="font-semibold text-n-900">{{ $sch->dayName() }}, {{ $sch->periodLabel() }}</div>
                    <div class="text-sm text-n-600">{{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }}</div>
                </td>
                <td class="px-5 py-4 font-semibold text-n-900">{{ $sch->classGroup->name }}</td>
                <td class="px-5 py-4 text-n-900">{{ $sch->subject->name }}</td>
                <td class="px-5 py-4">
                    <form method="POST" action="{{ route('admin.schedules.update', $sch) }}" class="flex flex-wrap items-center gap-2.5">
                        @csrf @method('PUT')
                        <select name="teacher_id" aria-label="Pilih guru untuk jadwal {{ $sch->classGroup->name }}"
                            class="min-h-10 rounded-lg border-[1.5px] border-n-400 bg-surface px-3 py-1.5 text-sm text-n-900">
                            <option value="">BELUM ADA GURU</option>
                            @foreach ($teachers as $t)
                                <option value="{{ $t->id }}" @selected($sch->teacher_id === $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="room" value="{{ $sch->room }}" placeholder="Ruang" aria-label="Ruang jadwal"
                            class="min-h-10 w-36 rounded-lg border-[1.5px] border-n-400 bg-surface px-3 py-1.5 text-sm text-n-900">
                        <x-button type="submit" size="sm" variant="secondary">Perbarui</x-button>
                        @if ($sch->teacher_id === null)
                            <x-status-badge tone="danger" icon="warn">Tanpa Guru</x-status-badge>
                        @endif
                    </form>
                </td>
                <td class="px-5 py-4 text-right">
                    <button type="button"
                        onclick="openConfirmModal({
                            formId: 'del-sch-{{ $sch->id }}',
                            title: 'Hapus Jadwal Blok',
                            summary: '{{ $sch->dayName() }} · {{ $sch->classGroup->name }} — {{ $sch->subject->name }}',
                            message: 'Jadwal blok akan dinonaktifkan (soft delete). Jurnal yang sudah terisi tetap tersimpan di arsip.',
                            submitLabel: 'Ya, Nonaktifkan',
                            variant: 'danger',
                            showNote: false
                        })"
                        class="min-h-10 px-3 py-1.5 rounded-lg text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                        Hapus
                    </button>
                    <form id="del-sch-{{ $sch->id }}" method="POST" action="{{ route('admin.schedules.destroy', $sch) }}" class="hidden">
                        @csrf @method('DELETE')
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state icon="clock" title="Tidak ada jadwal blok pada filter ini" description="Ubah filter semester/rombel atau tambahkan jadwal blok baru di atas." />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-table>

<x-pagination :paginator="$schedules" />
@endsection
