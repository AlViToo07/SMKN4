@extends('layouts.app')

@section('title', 'Monitoring Kinerja Guru')

@section('content')
@php
    $totals = [
        'expected' => 0,
        'filled' => 0,
        'draft' => 0,
        'signed' => 0,
        'validated' => 0,
        'returned' => 0,
        'absent' => 0,
    ];
    foreach ($rows as $r) {
        $totals['expected'] += (int) $r['expected'];
        $totals['filled'] += (int) $r['filled'];
        $totals['draft'] += (int) $r['draft'];
        $totals['signed'] += (int) $r['signed'];
        $totals['validated'] += (int) $r['validated'];
        $totals['returned'] += (int) $r['returned'];
        $totals['absent'] += (int) $r['absent'];
    }
    $overallRate = $totals['expected'] > 0
        ? round(min($totals['filled'], $totals['expected']) / $totals['expected'] * 100, 1)
        : null;
@endphp

<x-page-header
    title="Monitoring Kinerja Guru"
    breadcrumb="Kinerja Guru"
    subtitle="Rekap kepatuhan pengisian jurnal pembelajaran dibanding target jadwal blok{{ $semester ? ' (' . $semester->academicYear->name . ' · Sem. ' . $semester->name . ')' : '' }}. Akhir pekan dan hari non-efektif tidak dihitung.">
    <x-slot:actions>
        @role('waka_kurikulum')
            <x-button variant="success" :href="route('monitoring.teachers.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()])" icon="download">
                Export Excel (.xlsx)
            </x-button>
        @endrole
    </x-slot:actions>
</x-page-header>

<x-filter-bar>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <form id="monitoring-filter-form" method="GET" action="{{ route('monitoring.teachers') }}" class="flex flex-wrap items-center gap-3">
            <label for="mon-from" class="text-[0.9375rem] font-semibold text-n-800">Periode:</label>
            <x-input id="mon-from" type="date" name="from" value="{{ $from->toDateString() }}" class="!w-auto" />
            <span class="text-sm font-semibold text-n-600">s/d</span>
            <label for="mon-to" class="sr-only">Sampai tanggal</label>
            <x-input id="mon-to" type="date" name="to" value="{{ $to->toDateString() }}" class="!w-auto" />
            <x-button type="submit" variant="primary" icon="filter">Terapkan</x-button>
        </form>

        <div class="flex flex-wrap items-center gap-2 text-sm">
            <span class="font-semibold text-n-700">Rentang cepat:</span>
            <button type="button" data-range-preset="week" class="min-h-11 rounded-full border border-n-300 bg-surface px-3.5 py-1.5 font-semibold text-n-800 hover:bg-n-50 cursor-pointer transition-colors">
                Minggu Ini
            </button>
            <button type="button" data-range-preset="month" class="min-h-11 rounded-full border border-n-300 bg-surface px-3.5 py-1.5 font-semibold text-n-800 hover:bg-n-50 cursor-pointer transition-colors">
                Bulan Ini
            </button>
            <button type="button" data-range-preset="30d" class="min-h-11 rounded-full border border-n-300 bg-surface px-3.5 py-1.5 font-semibold text-n-800 hover:bg-n-50 cursor-pointer transition-colors">
                30 Hari Terakhir
            </button>
        </div>
    </div>
</x-filter-bar>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <x-stat-card label="Guru Terdata" value="{{ $rows->count() }}" icon="users" tone="brand" />
    <x-stat-card label="Total Target Jadwal" value="{{ $totals['expected'] }}" icon="calendar" tone="info" />
    <x-stat-card label="Total Jurnal Terisi" value="{{ $totals['filled'] }}" icon="doc-check" tone="ok" />
    <x-stat-card label="Capaian Keseluruhan" value="{{ $overallRate !== null ? $overallRate . '%' : '—' }}" icon="chart" tone="{{ ($overallRate ?? 0) >= 80 ? 'ok' : (($overallRate ?? 0) >= 50 ? 'warn' : 'danger') }}" />
</div>

{{-- Legenda Ambang (Ikon + Warna + Teks, teks >= 14px) --}}
<div class="mb-4 flex flex-wrap items-center gap-4 text-sm text-n-700">
    <span class="font-semibold text-n-900">Ambang Tingkat Pengisian:</span>
    <span class="inline-flex items-center gap-1.5 font-semibold text-ok-800">
        <x-icon name="check-circle" class="size-4" /> Baik (&ge; 80%)
    </span>
    <span class="inline-flex items-center gap-1.5 font-semibold text-warn-800">
        <x-icon name="warn" class="size-4" /> Perhatian (50–79%)
    </span>
    <span class="inline-flex items-center gap-1.5 font-semibold text-danger-800">
        <x-icon name="x-circle" class="size-4" /> Rendah (&lt; 50%)
    </span>
</div>

<x-table caption="Tabel kinerja pengisian jurnal pembelajaran setiap guru" data-sortable-table>
    <thead class="bg-n-50 text-sm font-semibold text-n-700">
        <tr>
            <th scope="col" class="px-4 py-3.5 sticky top-0 bg-n-50">
                <button type="button" data-sort-col="0" data-sort-type="text" class="inline-flex items-center gap-1.5 font-semibold text-n-800 hover:text-brand-700 cursor-pointer">
                    <span>Guru &amp; NIP</span>
                    <x-icon name="sort" class="size-4" />
                </button>
            </th>
            <th scope="col" class="px-4 py-3.5 text-center sticky top-0 bg-n-50">
                <button type="button" data-sort-col="1" data-sort-type="num" class="inline-flex items-center gap-1.5 font-semibold text-n-800 hover:text-brand-700 cursor-pointer">
                    <span>Target</span>
                    <x-icon name="sort" class="size-4" />
                </button>
            </th>
            <th scope="col" class="px-4 py-3.5 text-center sticky top-0 bg-n-50">
                <button type="button" data-sort-col="2" data-sort-type="num" class="inline-flex items-center gap-1.5 font-semibold text-n-800 hover:text-brand-700 cursor-pointer">
                    <span>Terisi</span>
                    <x-icon name="sort" class="size-4" />
                </button>
            </th>
            <th scope="col" class="px-4 py-3.5 sticky top-0 bg-n-50 min-w-[220px]">
                <button type="button" data-sort-col="3" data-sort-type="num" class="inline-flex items-center gap-1.5 font-semibold text-n-800 hover:text-brand-700 cursor-pointer">
                    <span>Tingkat Pengisian</span>
                    <x-icon name="sort" class="size-4" />
                </button>
            </th>
            <th scope="col" class="px-4 py-3.5 text-center sticky top-0 bg-n-50">
                <button type="button" data-sort-col="4" data-sort-type="num" class="inline-flex items-center gap-1.5 font-semibold text-n-800 hover:text-brand-700 cursor-pointer">
                    <span>Draf</span>
                    <x-icon name="sort" class="size-4" />
                </button>
            </th>
            <th scope="col" class="px-4 py-3.5 text-center sticky top-0 bg-n-50">
                <button type="button" data-sort-col="5" data-sort-type="num" class="inline-flex items-center gap-1.5 font-semibold text-n-800 hover:text-brand-700 cursor-pointer">
                    <span>Disahkan</span>
                    <x-icon name="sort" class="size-4" />
                </button>
            </th>
            <th scope="col" class="px-4 py-3.5 text-center sticky top-0 bg-n-50">
                <button type="button" data-sort-col="6" data-sort-type="num" class="inline-flex items-center gap-1.5 font-semibold text-n-800 hover:text-brand-700 cursor-pointer">
                    <span>Divalidasi</span>
                    <x-icon name="sort" class="size-4" />
                </button>
            </th>
            <th scope="col" class="px-4 py-3.5 text-center sticky top-0 bg-n-50">
                <button type="button" data-sort-col="7" data-sort-type="num" class="inline-flex items-center gap-1.5 font-semibold text-n-800 hover:text-brand-700 cursor-pointer">
                    <span>Dikembalikan</span>
                    <x-icon name="sort" class="size-4" />
                </button>
            </th>
            <th scope="col" class="px-4 py-3.5 text-center sticky top-0 bg-n-50">
                <button type="button" data-sort-col="8" data-sort-type="num" class="inline-flex items-center gap-1.5 font-semibold text-n-800 hover:text-brand-700 cursor-pointer">
                    <span>Berhalangan</span>
                    <x-icon name="sort" class="size-4" />
                </button>
            </th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200 num-tabular">
        @forelse ($rows as $row)
            <tr data-sort-row class="hover:bg-brand-50/40 transition-colors duration-150">
                <td class="px-4 py-4" data-sort-val="{{ $row['teacher']->name }}">
                    <div class="font-semibold text-n-900">{{ $row['teacher']->name }}</div>
                    <div class="text-sm text-n-600 font-mono">{{ $row['teacher']->employee_no }}</div>
                </td>
                <td class="px-4 py-4 text-center text-n-800" data-sort-val="{{ $row['expected'] }}">{{ $row['expected'] }}</td>
                <td class="px-4 py-4 text-center font-semibold text-n-900" data-sort-val="{{ $row['filled'] }}">{{ $row['filled'] }}</td>
                <td class="px-4 py-4" data-sort-val="{{ $row['fill_rate'] ?? -1 }}">
                    <x-progress-bar :rate="$row['fill_rate']" />
                </td>
                <td class="px-4 py-4 text-center text-n-700" data-sort-val="{{ $row['draft'] }}">{{ $row['draft'] }}</td>
                <td class="px-4 py-4 text-center font-semibold text-info-800" data-sort-val="{{ $row['signed'] }}">{{ $row['signed'] }}</td>
                <td class="px-4 py-4 text-center font-semibold text-ok-800" data-sort-val="{{ $row['validated'] }}">{{ $row['validated'] }}</td>
                <td class="px-4 py-4 text-center font-semibold text-warn-800" data-sort-val="{{ $row['returned'] }}">{{ $row['returned'] }}</td>
                <td class="px-4 py-4 text-center font-semibold text-danger-800" data-sort-val="{{ $row['absent'] }}">{{ $row['absent'] }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="9">
                    <x-empty-state icon="chart" title="Belum ada data kinerja pada rentang tanggal ini" description="Ubah rentang tanggal atau pastikan jadwal blok dan data guru telah ditetapkan pada semester aktif." />
                </td>
            </tr>
        @endforelse
    </tbody>
    @if ($rows->isNotEmpty())
        <tfoot class="bg-n-100 border-t-2 border-n-300 font-bold text-n-900 num-tabular">
            <tr>
                <td class="px-4 py-4 text-sm">TOTAL ({{ $rows->count() }} Guru)</td>
                <td class="px-4 py-4 text-center">{{ $totals['expected'] }}</td>
                <td class="px-4 py-4 text-center">{{ $totals['filled'] }}</td>
                <td class="px-4 py-4">
                    <x-progress-bar :rate="$overallRate" />
                </td>
                <td class="px-4 py-4 text-center">{{ $totals['draft'] }}</td>
                <td class="px-4 py-4 text-center text-info-800">{{ $totals['signed'] }}</td>
                <td class="px-4 py-4 text-center text-ok-800">{{ $totals['validated'] }}</td>
                <td class="px-4 py-4 text-center text-warn-800">{{ $totals['returned'] }}</td>
                <td class="px-4 py-4 text-center text-danger-800">{{ $totals['absent'] }}</td>
            </tr>
        </tfoot>
    @endif
</x-table>

<script>
    (function () {
        const fromInput = document.getElementById('mon-from');
        const toInput = document.getElementById('mon-to');
        const form = document.getElementById('monitoring-filter-form');
        const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

        document.querySelectorAll('[data-range-preset]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!fromInput || !toInput || !form) return;
                const now = new Date();
                const preset = btn.getAttribute('data-range-preset');
                let fromDate = new Date(now);

                if (preset === 'week') {
                    const day = now.getDay() || 7;
                    fromDate.setDate(now.getDate() - (day - 1));
                } else if (preset === 'month') {
                    fromDate = new Date(now.getFullYear(), now.getMonth(), 1);
                } else if (preset === '30d') {
                    fromDate.setDate(now.getDate() - 29);
                }

                fromInput.value = fmt(fromDate);
                toInput.value = fmt(now);
                form.submit();
            });
        });
    })();
</script>
@endsection
