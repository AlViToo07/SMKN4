@extends('layouts.app')

@section('title', 'Monitoring Kinerja Perwalian')

@section('content')
<x-page-header
    title="Monitoring Kinerja Perwalian Rombel"
    breadcrumb="Kinerja Perwalian"
    subtitle="Pemantauan terpisah pembinaan rombel 2-mingguan oleh Guru Wali{{ $semester ? ' (' . $semester->academicYear->name . ' · Sem. ' . $semester->name . ')' : '' }}. Tidak dihitung ke KPI 1–4 reguler.">
    <x-slot:actions>
        @role('waka_kurikulum')
            <x-button variant="success" :href="route('monitoring.perwalian.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()])" icon="download">
                Export Excel (.xlsx)
            </x-button>
        @endrole
    </x-slot:actions>
</x-page-header>

<x-filter-bar>
    <form method="GET" action="{{ route('monitoring.perwalian') }}" class="flex flex-wrap items-center gap-3">
        <label for="pw-from" class="text-[0.9375rem] font-semibold text-n-800">Periode:</label>
        <x-input id="pw-from" type="date" name="from" value="{{ $from->toDateString() }}" class="!w-auto" />
        <span class="text-sm font-semibold text-n-600">s/d</span>
        <label for="pw-to" class="sr-only">Sampai tanggal</label>
        <x-input id="pw-to" type="date" name="to" value="{{ $to->toDateString() }}" class="!w-auto" />
        <x-button type="submit" variant="primary" icon="filter">Terapkan</x-button>
    </form>
</x-filter-bar>

{{-- Peringatan Pembinaan Perwalian --}}
@if ($withoutHomeroom->isNotEmpty() || $withoutSchedule->isNotEmpty() || $staleGuidance->isNotEmpty())
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        @if ($withoutHomeroom->isNotEmpty())
            <x-alert variant="danger" icon="warn" title="{{ $withoutHomeroom->count() }} Rombel Tanpa Guru Wali">
                {{ $withoutHomeroom->pluck('name')->implode(', ') }}
            </x-alert>
        @endif
        @if ($withoutSchedule->isNotEmpty())
            <x-alert variant="warn" icon="clock" title="{{ $withoutSchedule->count() }} Rombel Tanpa Jadwal Perwalian">
                {{ $withoutSchedule->pluck('name')->implode(', ') }}
            </x-alert>
        @endif
        @if ($staleGuidance->isNotEmpty())
            <x-alert variant="warn" icon="calendar" title="{{ $staleGuidance->count() }} Rombel Belum Dibina > 2 Siklus">
                {{ $staleGuidance->map(fn ($i) => $i['class_group']->name)->implode(', ') }}
            </x-alert>
        @endif
    </div>
@endif

<x-table caption="Tabel kinerja pembinaan perwalian per guru wali dan rombel" data-sortable-table>
    <thead class="bg-n-50 text-[0.8125rem] font-semibold text-n-700">
        <tr>
            <th scope="col" class="px-3 py-3 sticky top-0 bg-n-50">Rombel &amp; Guru Wali</th>
            <th scope="col" class="px-2 py-3 text-center sticky top-0 bg-n-50">Target</th>
            <th scope="col" class="px-2 py-3 text-center sticky top-0 bg-n-50">Terisi</th>
            <th scope="col" class="px-3 py-3 sticky top-0 bg-n-50 min-w-[165px]">Tingkat Pengisian</th>
            <th scope="col" class="px-2 py-3 text-center sticky top-0 bg-n-50">Draf</th>
            <th scope="col" class="px-2 py-3 text-center sticky top-0 bg-n-50">Disahkan</th>
            <th scope="col" class="px-2 py-3 text-center sticky top-0 bg-n-50">Divalidasi</th>
            <th scope="col" class="px-2 py-3 text-center sticky top-0 bg-n-50">Dikembalikan</th>
            <th scope="col" class="px-2 py-3 text-center sticky top-0 bg-n-50">Berhalangan</th>
            <th scope="col" class="px-3 py-3 sticky top-0 bg-n-50">Perwalian Terakhir</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200 num-tabular">
        @forelse ($rows as $row)
            <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                <td class="px-3 py-3">
                    <div class="font-semibold text-n-900">{{ $row['class_group']->name }} ({{ $row['class_group']->program->code }})</div>
                    <div class="text-sm text-n-700">{{ $row['teacher']?->name ?? '—' }}</div>
                </td>
                <td class="px-2 py-3 text-center">{{ $row['expected'] }}</td>
                <td class="px-2 py-3 text-center font-semibold text-n-900">{{ $row['filled'] }}</td>
                <td class="px-3 py-3"><x-progress-bar :rate="$row['fill_rate']" /></td>
                <td class="px-2 py-3 text-center text-n-700">{{ $row['draft'] }}</td>
                <td class="px-2 py-3 text-center font-semibold text-info-800">{{ $row['signed'] }}</td>
                <td class="px-2 py-3 text-center font-semibold text-ok-800">{{ $row['validated'] }}</td>
                <td class="px-2 py-3 text-center font-semibold text-warn-800">{{ $row['returned'] }}</td>
                <td class="px-2 py-3 text-center font-semibold text-danger-800">{{ $row['absent'] }}</td>
                <td class="px-3 py-3 text-sm text-n-700 whitespace-nowrap">{{ $row['last_date']?->translatedFormat('d M Y') ?? 'Belum pernah' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="10">
                    <x-empty-state icon="users" title="Belum ada rombel dengan guru wali pada semester ini" description="Tetapkan guru wali pada Data Rombel untuk mulai memantau pembinaan perwalian." />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-table>
@endsection
