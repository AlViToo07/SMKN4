@extends('layouts.app')

@section('title', 'Arsip Repository Jurnal')

@section('content')
<x-page-header
    title="Arsip Repository Jurnal"
    breadcrumb="Arsip Jurnal"
    subtitle="{{ $canMonitorAll ? 'Telusuri seluruh riwayat arsip jurnal pembelajaran dan perwalian lintas tanggal, semester, dan kata kunci materi.' : 'Telusuri riwayat seluruh jurnal pembelajaran yang pernah Anda isi.' }}">
    <x-slot:actions>
        <x-button type="button" variant="secondary" icon="printer" onclick="window.print()" class="print:hidden">
            Cetak / Simpan PDF
        </x-button>
        @role('waka_kurikulum')
            <x-button variant="success" :href="route('journals.archive.export', array_filter($filters))" icon="download" class="print:hidden">
                Export Excel (.xlsx)
            </x-button>
        @endrole
    </x-slot:actions>
</x-page-header>

<x-filter-bar class="print:hidden">
    <form method="GET" action="{{ route('journals.archive') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <x-field label="Semester" for="arc-semester">
            <x-select id="arc-semester" name="semester_id">
                <option value="">-- Semua Semester --</option>
                @foreach ($semesters as $sem)
                    <option value="{{ $sem->id }}" @selected((string) $filters['semester_id'] === (string) $sem->id)>
                        {{ $sem->academicYear?->name }} · {{ $sem->name }}
                    </option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Jurusan" for="arc-program">
            <x-select id="arc-program" name="program_id">
                <option value="">-- Semua Jurusan --</option>
                @foreach ($programs as $prog)
                    <option value="{{ $prog->id }}" @selected((string) $filters['program_id'] === (string) $prog->id)>
                        {{ $prog->code }} — {{ $prog->name }}
                    </option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Rombongan Belajar" for="arc-cg">
            <x-select id="arc-cg" name="class_group_id">
                <option value="">-- Semua Rombel --</option>
                @foreach ($classGroups as $cg)
                    <option value="{{ $cg->id }}" @selected((string) $filters['class_group_id'] === (string) $cg->id)>
                        {{ $cg->name }} ({{ $cg->program?->code }})
                    </option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Mata Pelajaran" for="arc-subject">
            <x-select id="arc-subject" name="subject_id">
                <option value="">-- Semua Mapel --</option>
                @foreach ($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected((string) $filters['subject_id'] === (string) $sub->id)>
                        Kelas {{ $sub->grade }} — {{ $sub->name }}
                    </option>
                @endforeach
            </x-select>
        </x-field>

        @if ($canMonitorAll)
            <x-field label="Guru Pelaksana" for="arc-teacher">
                <x-select id="arc-teacher" name="teacher_id">
                    <option value="">-- Semua Guru --</option>
                    @foreach ($teachers as $t)
                        <option value="{{ $t->id }}" @selected((string) $filters['teacher_id'] === (string) $t->id)>
                            {{ $t->name }} ({{ $t->employee_no }})
                        </option>
                    @endforeach
                </x-select>
            </x-field>
        @endif

        <x-field label="Status Jurnal" for="arc-status">
            <x-select id="arc-status" name="status">
                <option value="">-- Semua Status --</option>
                <option value="draft" @selected($filters['status'] === 'draft')>Draf</option>
                <option value="signed" @selected($filters['status'] === 'signed')>Disahkan</option>
                <option value="validated" @selected($filters['status'] === 'validated')>Divalidasi</option>
                <option value="returned" @selected($filters['status'] === 'returned')>Dikembalikan</option>
            </x-select>
        </x-field>

        <x-field label="Dari Tanggal" for="arc-from">
            <x-input id="arc-from" type="date" name="from" value="{{ $filters['from'] }}" />
        </x-field>

        <x-field label="Sampai Tanggal" for="arc-to">
            <x-input id="arc-to" type="date" name="to" value="{{ $filters['to'] }}" />
        </x-field>

        <div class="sm:col-span-2 {{ $canMonitorAll ? 'lg:col-span-3' : 'lg:col-span-4' }}">
            <x-field label="Kata Kunci Materi / Uraian Kegiatan" for="arc-q">
                <x-input id="arc-q" name="q" value="{{ $filters['q'] }}" placeholder="Cari topik materi atau uraian kegiatan..." />
            </x-field>
        </div>

        <div class="flex items-end gap-2">
            <x-button type="submit" variant="primary" icon="search" class="flex-1">Cari Arsip</x-button>
            <x-button variant="ghost" :href="route('journals.archive')">Reset</x-button>
        </div>
    </form>
</x-filter-bar>

<x-table caption="Hasil pencarian arsip repository jurnal pembelajaran">
    <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
        <tr>
            <th scope="col" class="px-4 py-3.5">Tanggal &amp; Jam</th>
            <th scope="col" class="px-4 py-3.5">Rombel &amp; Mapel</th>
            <th scope="col" class="px-4 py-3.5">Guru Pelaksana</th>
            <th scope="col" class="px-4 py-3.5">Materi / Topik</th>
            <th scope="col" class="px-4 py-3.5">Status</th>
            <th scope="col" class="px-4 py-3.5 text-right print:hidden">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200 text-sm">
        @forelse ($journals as $j)
            <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                <td class="px-4 py-3.5 whitespace-nowrap num-tabular">
                    <div class="font-semibold text-n-900">{{ $j->date?->translatedFormat('d M Y') }}</div>
                    <div class="text-n-600">Jam {{ $j->period_start }}–{{ $j->period_end }} ({{ substr((string) $j->starts_at, 0, 5) }}–{{ substr((string) $j->ends_at, 0, 5) }})</div>
                </td>
                <td class="px-4 py-3.5">
                    <div class="font-semibold text-n-900">{{ $j->classGroup?->name ?? '—' }} <span class="text-n-600 font-normal">({{ $j->classGroup?->program?->code }})</span></div>
                    <div class="text-n-700">{{ $j->subject?->name ?? '—' }}</div>
                </td>
                <td class="px-4 py-3.5">
                    <div class="font-medium text-n-900">{{ $j->teacher?->name ?? '—' }}</div>
                    <div class="text-xs font-mono text-n-600">{{ $j->teacher?->employee_no ?? '' }}</div>
                </td>
                <td class="px-4 py-3.5 max-w-sm">
                    <div class="text-n-900 font-medium line-clamp-2">{{ $j->topic ?: '—' }}</div>
                    <div class="mt-1">
                        <x-session-status :status="$j->session_status" :reason="$j->absence_reason" />
                    </div>
                </td>
                <td class="px-4 py-3.5 whitespace-nowrap">
                    <x-journal-status :status="$j->status" />
                </td>
                <td class="px-4 py-3.5 text-right whitespace-nowrap print:hidden">
                    <x-button size="sm" variant="secondary" :href="route('journals.show', $j)">Detail</x-button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-empty-state icon="search" title="Tidak ada arsip jurnal ditemukan" description="Coba sesuaikan filter semester, tanggal, atau kata kunci pencarian." />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-table>

<div class="print:hidden">
    <x-pagination :paginator="$journals" />
</div>
@endsection
