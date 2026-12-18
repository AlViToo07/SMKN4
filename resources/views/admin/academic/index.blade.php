@extends('layouts.app')

@section('title', 'Struktur Akademik & Hari Non-Efektif')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Struktur Akademik, Jurusan & Hari Non-Efektif"
    breadcrumb="Akademik & Libur"
    subtitle="Hanya satu Tahun Ajaran dan satu Semester yang dapat berstatus Aktif secara bersamaan." />

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    {{-- Kolom Kiri: Tahun Ajaran & Semester --}}
    <div class="space-y-6">
        <x-card title="Tahun Ajaran & Semester">
            <div class="space-y-6">
                <form method="POST" action="{{ route('admin.academic.years.store') }}" class="space-y-4">
                    @csrf
                    <h3 class="text-base font-semibold text-n-900">Tambah Tahun Ajaran Baru</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-field label="Nama Tahun Ajaran" for="ay-name" name="name" :required="true">
                            <x-input id="ay-name" name="name" placeholder="2026/2027" required />
                        </x-field>
                        <div class="flex items-end pb-1">
                            <label class="inline-flex items-center gap-2.5 min-h-11 text-sm font-semibold text-n-800 cursor-pointer">
                                <input type="checkbox" name="is_current" value="1" class="size-5 rounded border-n-400 text-brand-700">
                                <span>Jadikan Tahun Ajaran Aktif</span>
                            </label>
                        </div>
                        <x-field label="Tanggal Mulai" for="ay-start" name="starts_on" :required="true">
                            <x-input id="ay-start" type="date" name="starts_on" required />
                        </x-field>
                        <x-field label="Tanggal Selesai" for="ay-end" name="ends_on" :required="true">
                            <x-input id="ay-end" type="date" name="ends_on" required />
                        </x-field>
                    </div>
                    <x-button type="submit" variant="primary" icon="plus" class="w-full sm:w-auto">
                        Tambah Tahun Ajaran
                    </x-button>
                </form>

                <div class="border-t border-n-200 pt-5">
                    <form method="POST" action="{{ route('admin.academic.semesters.store') }}" class="space-y-4">
                        @csrf
                        <h3 class="text-base font-semibold text-n-900">Tambah / Perbarui Semester</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-field label="Tahun Ajaran" for="sem-ay" name="academic_year_id" :required="true">
                                <x-select id="sem-ay" name="academic_year_id" required>
                                    @foreach ($academicYears as $ay)
                                        <option value="{{ $ay->id }}">{{ $ay->name }}</option>
                                    @endforeach
                                </x-select>
                            </x-field>
                            <x-field label="Semester" for="sem-name" name="name" :required="true">
                                <x-select id="sem-name" name="name" required>
                                    <option value="Ganjil">Ganjil</option>
                                    <option value="Genap">Genap</option>
                                </x-select>
                            </x-field>
                            <x-field label="Tanggal Mulai" for="sem-start" name="starts_on" :required="true">
                                <x-input id="sem-start" type="date" name="starts_on" required />
                            </x-field>
                            <x-field label="Tanggal Selesai" for="sem-end" name="ends_on" :required="true">
                                <x-input id="sem-end" type="date" name="ends_on" required />
                            </x-field>
                        </div>
                        <label class="inline-flex items-center gap-2.5 min-h-11 text-sm font-semibold text-n-800 cursor-pointer">
                            <input type="checkbox" name="is_current" value="1" class="size-5 rounded border-n-400 text-brand-700">
                            <span>Jadikan Semester Aktif</span>
                        </label>
                        <div>
                            <x-button type="submit" variant="secondary" icon="save" class="w-full sm:w-auto">
                                Simpan Semester
                            </x-button>
                        </div>
                    </form>
                </div>

                <div class="border-t border-n-200 pt-5 space-y-3">
                    <h3 class="text-base font-semibold text-n-900">Daftar Tahun Ajaran &amp; Semester</h3>
                    @forelse ($academicYears as $ay)
                        <div class="rounded-[12px] border {{ $ay->is_current ? 'border-ok-700/40 bg-ok-50/45' : 'border-n-200 bg-n-50/80' }} p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-base text-n-900">{{ $ay->name }}</div>
                                    <div class="text-sm text-n-600 num-tabular">{{ $ay->starts_on->translatedFormat('d M Y') }} – {{ $ay->ends_on->translatedFormat('d M Y') }}</div>
                                </div>
                                @if ($ay->is_current)
                                    <x-status-badge status="active">Tahun Aktif</x-status-badge>
                                @else
                                    <form method="POST" action="{{ route('admin.academic.years.current', $ay) }}">
                                        @csrf
                                        <x-button type="submit" size="sm" variant="secondary">Aktifkan</x-button>
                                    </form>
                                @endif
                            </div>

                            <details class="text-sm">
                                <summary class="inline-flex items-center gap-1.5 font-semibold text-brand-700 hover:underline cursor-pointer">
                                    <x-icon name="edit" class="size-4" /> Edit Rentang Tanggal Tahun Ajaran
                                </summary>
                                <form method="POST" action="{{ route('admin.academic.years.update', $ay) }}" class="mt-2.5 grid grid-cols-1 sm:grid-cols-4 gap-2 items-end bg-surface p-3 rounded-lg border border-n-200">
                                    @csrf @method('PUT')
                                    <x-input name="name" value="{{ $ay->name }}" required aria-label="Nama tahun ajaran" />
                                    <x-input type="date" name="starts_on" value="{{ $ay->starts_on->toDateString() }}" required aria-label="Tanggal mulai" />
                                    <x-input type="date" name="ends_on" value="{{ $ay->ends_on->toDateString() }}" required aria-label="Tanggal selesai" />
                                    <x-button type="submit" size="sm" variant="secondary">Simpan</x-button>
                                </form>
                            </details>

                            <div class="space-y-2.5 pl-3.5 border-l-2 border-n-300">
                                @forelse ($ay->semesters as $sem)
                                    <div class="space-y-1.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                            <div class="num-tabular">
                                                <span class="font-semibold text-n-900">Semester {{ $sem->name }}</span>
                                                <span class="text-n-600">({{ $sem->starts_on->translatedFormat('d M Y') }} – {{ $sem->ends_on->translatedFormat('d M Y') }})</span>
                                            </div>
                                            @if ($sem->is_current)
                                                <x-status-badge tone="brand" icon="check-circle">Semester Aktif</x-status-badge>
                                            @else
                                                <form method="POST" action="{{ route('admin.academic.semesters.current', $sem) }}">
                                                    @csrf
                                                    <button type="submit" class="min-h-10 px-3 py-1.5 rounded-lg border border-n-300 bg-surface text-sm font-semibold text-brand-700 hover:bg-brand-50 cursor-pointer">
                                                        Aktifkan
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                        <details class="text-xs">
                                            <summary class="text-n-600 hover:text-brand-700 cursor-pointer font-medium">Ubah tanggal semester</summary>
                                            <form method="POST" action="{{ route('admin.academic.semesters.update', $sem) }}" class="mt-1.5 flex flex-wrap items-center gap-2">
                                                @csrf @method('PUT')
                                                <x-input type="date" name="starts_on" value="{{ $sem->starts_on->toDateString() }}" class="!w-auto" required />
                                                <span class="text-n-600">s/d</span>
                                                <x-input type="date" name="ends_on" value="{{ $sem->ends_on->toDateString() }}" class="!w-auto" required />
                                                <x-button type="submit" size="sm" variant="secondary">Simpan</x-button>
                                            </form>
                                        </details>
                                    </div>
                                @empty
                                    <div class="text-sm text-n-600">Belum ada semester pada tahun ajaran ini.</div>
                                @endforelse
                            </div>
                        </div>
                    @empty
                        <x-empty-state icon="calendar" title="Belum ada tahun ajaran" />
                    @endforelse
                </div>
            </div>
        </x-card>
    </div>

    {{-- Kolom Kanan: Program Keahlian & Hari Non-Efektif --}}
    <div class="space-y-6">
        <x-card title="Program Keahlian / Jurusan">
            <form method="POST" action="{{ route('admin.academic.programs.store') }}" class="flex flex-col sm:flex-row gap-3 mb-5">
                @csrf
                <div class="sm:w-36">
                    <label for="prog-code" class="sr-only">Kode Jurusan</label>
                    <x-input id="prog-code" name="code" placeholder="Kode (TM)" required />
                </div>
                <div class="flex-1">
                    <label for="prog-name" class="sr-only">Nama Program Keahlian</label>
                    <x-input id="prog-name" name="name" placeholder="Nama Program Keahlian" required />
                </div>
                <x-button type="submit" variant="primary" icon="plus">Tambah</x-button>
            </form>

            <div class="divide-y divide-n-200 text-[0.9375rem]">
                @forelse ($programs as $prog)
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="inline-flex items-center rounded bg-brand-50 border border-brand-200 px-2.5 py-0.5 font-mono text-sm font-bold text-brand-900 mr-2">{{ $prog->code }}</span>
                            <span class="font-medium text-n-900">{{ $prog->name }}</span>
                        </div>
                        <button type="button"
                            onclick="openConfirmModal({
                                formId: 'del-prog-{{ $prog->id }}',
                                title: 'Hapus Program Keahlian',
                                summary: '{{ $prog->code }} — {{ $prog->name }}',
                                message: 'Data jurusan akan dinonaktifkan (soft delete) tanpa merusak arsip jurnal pembelajaran terdahulu.',
                                submitLabel: 'Ya, Nonaktifkan',
                                variant: 'danger',
                                showNote: false
                            })"
                            class="min-h-10 px-3 py-1.5 rounded-lg text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer shrink-0">
                            Hapus
                        </button>
                        <form id="del-prog-{{ $prog->id }}" method="POST" action="{{ route('admin.academic.programs.destroy', $prog) }}" class="hidden">
                            @csrf @method('DELETE')
                        </form>
                    </div>
                @empty
                    <x-empty-state icon="db" title="Belum ada program keahlian" />
                @endforelse
            </div>

            @if (($trashedPrograms ?? collect())->isNotEmpty())
                <details class="mt-4 pt-3 border-t border-n-200">
                    <summary class="text-sm font-semibold text-n-700 cursor-pointer hover:text-brand-700">
                        Arsip Jurusan Dinonaktifkan ({{ $trashedPrograms->count() }}) — Pulihkan
                    </summary>
                    <div class="mt-2.5 divide-y divide-n-200 text-sm">
                        @foreach ($trashedPrograms as $tp)
                            <div class="py-2 flex items-center justify-between gap-3">
                                <span class="text-n-700"><strong class="font-mono">{{ $tp->code }}</strong> — {{ $tp->name }}</span>
                                <form method="POST" action="{{ route('admin.academic.programs.restore', $tp->id) }}">
                                    @csrf
                                    <x-button type="submit" size="sm" variant="secondary" icon="undo">Pulihkan</x-button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </x-card>

        <x-card title="Hari Non-Efektif (Libur / Ujian / Kegiatan)" subtitle="Tanggal yang dicatat di sini dikecualikan dari target kinerja guru.">
            <form method="GET" action="{{ route('admin.academic.index') }}" class="flex flex-wrap items-center gap-2 mb-4 pb-3 border-b border-n-200">
                <label for="hol-filter-sem" class="text-sm font-semibold text-n-700">Filter Semester:</label>
                <x-select id="hol-filter-sem" name="holiday_semester_id" class="!w-auto">
                    <option value="">-- Semua Semester --</option>
                    @foreach ($semesters as $sem)
                        <option value="{{ $sem->id }}" @selected((string) ($holidaySemesterId ?? '') === (string) $sem->id)>
                            {{ $sem->academicYear->name }} - {{ $sem->name }}
                        </option>
                    @endforeach
                </x-select>
                <x-button type="submit" size="sm" variant="secondary" icon="filter">Filter</x-button>
            </form>
            <form method="POST" action="{{ route('admin.academic.holidays.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
                @csrf
                <x-field label="Semester" for="hol-sem" name="semester_id" :required="true">
                    <x-select id="hol-sem" name="semester_id" required>
                        @foreach ($semesters as $sem)
                            <option value="{{ $sem->id }}">{{ $sem->academicYear->name }} - {{ $sem->name }}</option>
                        @endforeach
                    </x-select>
                </x-field>

                <x-field label="Tanggal" for="hol-date" name="date" :required="true">
                    <x-input id="hol-date" type="date" name="date" required />
                </x-field>

                <x-field label="Jenis Hari Non-Efektif" for="hol-type" name="type" :required="true">
                    <x-select id="hol-type" name="type" required>
                        @foreach ($holidayTypes as $ht)
                            <option value="{{ $ht }}">{{ ucfirst($ht) }}</option>
                        @endforeach
                    </x-select>
                </x-field>

                <x-field label="Keterangan" for="hol-note" name="note" :optional="true">
                    <x-input id="hol-note" name="note" placeholder="Contoh: Hari Kemerdekaan RI" />
                </x-field>

                <div class="sm:col-span-2">
                    <x-button type="submit" variant="secondary" icon="calendar" class="w-full sm:w-auto">
                        Simpan Hari Non-Efektif
                    </x-button>
                </div>
            </form>

            <div class="divide-y divide-n-200 max-h-80 overflow-y-auto text-sm">
                @forelse ($holidays as $h)
                    @php($hTone = $h->type === 'libur' ? 'danger' : ($h->type === 'ujian' ? 'info' : 'warn'))
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="font-semibold text-n-900 num-tabular">{{ $h->date->translatedFormat('d M Y') }}</span>
                            <x-status-badge :tone="$hTone">{{ ucfirst($h->type) }}</x-status-badge>
                            <span class="text-n-700 truncate">{{ $h->note ?: '—' }}</span>
                        </div>
                        <button type="button"
                            onclick="openConfirmModal({
                                formId: 'del-hol-{{ $h->id }}',
                                title: 'Hapus Hari Non-Efektif',
                                summary: '{{ $h->date->translatedFormat('d M Y') }} ({{ ucfirst($h->type) }})',
                                message: 'Tanggal ini akan kembali dihitung sebagai hari efektif KBM.',
                                submitLabel: 'Ya, Hapus',
                                variant: 'danger',
                                showNote: false
                            })"
                            class="min-h-10 px-3 py-1.5 rounded-lg text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer shrink-0">
                            Hapus
                        </button>
                        <form id="del-hol-{{ $h->id }}" method="POST" action="{{ route('admin.academic.holidays.destroy', $h) }}" class="hidden">
                            @csrf @method('DELETE')
                        </form>
                    </div>
                @empty
                    <x-empty-state icon="calendar" title="Belum ada daftar hari non-efektif" />
                @endforelse
            </div>
            <div class="mt-3">
                <x-pagination :paginator="$holidays" />
            </div>
        </x-card>
    </div>
</div>
@endsection
