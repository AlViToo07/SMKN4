@extends('layouts.app')

@section('title', 'Monitoring Kegiatan Kokurikuler')

@section('content')
<x-page-header
    title="Monitoring Kegiatan & Jurnal Kokurikuler"
    breadcrumb="Kinerja Kokurikuler"
    subtitle="Pemantauan jurnal kegiatan di luar kelas yang diisi oleh masing-masing Guru Wali Kelas atau Pendamping / Fasilitator.">
    <x-slot:actions>
        @role('waka_kurikulum')
            <x-button variant="success" :href="route('monitoring.cocurricular.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()])" icon="download">
                Export Excel (.xlsx)
            </x-button>
        @endrole
    </x-slot:actions>
</x-page-header>

<x-filter-bar>
    <form method="GET" action="{{ route('monitoring.cocurricular') }}" class="flex flex-wrap items-center gap-3">
        <label for="cc-from" class="text-[0.9375rem] font-semibold text-n-800">Periode:</label>
        <x-input id="cc-from" type="date" name="from" value="{{ $from->toDateString() }}" class="!w-auto" />
        <span class="text-sm font-semibold text-n-600">s/d</span>
        <label for="cc-to" class="sr-only">Sampai tanggal</label>
        <x-input id="cc-to" type="date" name="to" value="{{ $to->toDateString() }}" class="!w-auto" />
        <x-button type="submit" variant="primary" icon="filter">Terapkan</x-button>
    </form>
</x-filter-bar>

<div class="space-y-6">
    <x-table caption="Rekap jurnal kokurikuler per guru pelaksana (wali kelas / pendamping)">
        <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
            <tr>
                <th scope="col" class="px-4 py-3.5">Guru Pelaksana</th>
                <th scope="col" class="px-4 py-3.5 text-center">Total Jurnal</th>
                <th scope="col" class="px-4 py-3.5 text-center">Sebagai Wali Kelas</th>
                <th scope="col" class="px-4 py-3.5 text-center">Sebagai Pendamping</th>
                <th scope="col" class="px-4 py-3.5 text-center">Draf</th>
                <th scope="col" class="px-4 py-3.5 text-center">Disahkan</th>
                <th scope="col" class="px-4 py-3.5 text-center">Divalidasi</th>
                <th scope="col" class="px-4 py-3.5 text-center">Dikembalikan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-n-200 num-tabular">
            @forelse ($byFacilitator as $row)
                <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                    <td class="px-4 py-4">
                        <div class="font-semibold text-n-900">{{ $row['teacher']?->name ?? '—' }}</div>
                        <div class="text-sm text-n-600 font-mono">{{ $row['teacher']?->employee_no ?? '—' }}</div>
                    </td>
                    <td class="px-4 py-4 text-center font-semibold text-n-900">{{ $row['filled'] }}</td>
                    <td class="px-4 py-4 text-center text-brand-800 font-semibold">{{ $row['wali_kelas'] }}</td>
                    <td class="px-4 py-4 text-center text-n-800">{{ $row['pendamping'] }}</td>
                    <td class="px-4 py-4 text-center text-n-700">{{ $row['draft'] }}</td>
                    <td class="px-4 py-4 text-center font-semibold text-info-800">{{ $row['signed'] }}</td>
                    <td class="px-4 py-4 text-center font-semibold text-ok-800">{{ $row['validated'] }}</td>
                    <td class="px-4 py-4 text-center font-semibold text-warn-800">{{ $row['returned'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <x-empty-state icon="users" title="Belum ada jurnal kokurikuler pada rentang tanggal ini" />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-table>

    <x-table caption="Ringkasan jurnal berdasarkan kegiatan atau master kegiatan">
        <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
            <tr>
                <th scope="col" class="px-4 py-3.5">Nama Kegiatan</th>
                <th scope="col" class="px-4 py-3.5">Jenis</th>
                <th scope="col" class="px-4 py-3.5 text-center">Jumlah Jurnal Guru</th>
                <th scope="col" class="px-4 py-3.5 text-center">Draf</th>
                <th scope="col" class="px-4 py-3.5 text-center">Disahkan</th>
                <th scope="col" class="px-4 py-3.5 text-center">Divalidasi</th>
                <th scope="col" class="px-4 py-3.5 text-center">Dikembalikan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-n-200 num-tabular">
            @forelse ($byActivity as $act)
                <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                    <td class="px-4 py-4 font-semibold text-n-900">
                        {{ $act['title'] }}
                        @if ($act['is_master'])
                            <span class="ml-2 inline-flex items-center rounded bg-brand-50 border border-brand-200 px-2 py-0.5 text-sm font-semibold text-brand-900">Master</span>
                        @endif
                    </td>
                    <td class="px-4 py-4 text-n-700">{{ \App\Models\CocurricularSession::MODES[$act['mode']] ?? $act['mode'] }}</td>
                    <td class="px-4 py-4 text-center font-semibold">{{ $act['journals_count'] }}</td>
                    <td class="px-4 py-4 text-center text-n-700">{{ $act['draft'] }}</td>
                    <td class="px-4 py-4 text-center text-info-800 font-semibold">{{ $act['signed'] }}</td>
                    <td class="px-4 py-4 text-center text-ok-800 font-semibold">{{ $act['validated'] }}</td>
                    <td class="px-4 py-4 text-center text-warn-800 font-semibold">{{ $act['returned'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-empty-state icon="calendar" title="Belum ada rekap kegiatan pada rentang tanggal ini" />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-table>
</div>
@endsection
