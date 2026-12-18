@extends('layouts.app')

@section('title', 'Import Excel Data Master')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Wizard Import Excel Data Master & Jadwal"
    breadcrumb="Import Excel"
    subtitle="Unggah spreadsheet ke area staging, periksa hasil validasi baris demi baris, lalu konfirmasi." />

{{-- Stepper Wizard 4 Tahap --}}
<ol aria-label="Tahapan import Excel" class="mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <li class="rounded-[12px] border border-brand-600 bg-brand-50 p-3.5 flex items-center gap-3">
        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-white">1</span>
        <div>
            <div class="text-sm font-bold text-brand-900">Unggah File</div>
            <div class="text-sm text-brand-800">Pilih tipe &amp; berkas .xlsx/.csv</div>
        </div>
    </li>
    <li class="rounded-[12px] border border-n-200 bg-surface p-3.5 flex items-center gap-3">
        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-n-200 text-sm font-bold text-n-800">2</span>
        <div>
            <div class="text-sm font-semibold text-n-900">Validasi Staging</div>
            <div class="text-sm text-n-600">Cek format &amp; bentrok otomatis</div>
        </div>
    </li>
    <li class="rounded-[12px] border border-n-200 bg-surface p-3.5 flex items-center gap-3">
        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-n-200 text-sm font-bold text-n-800">3</span>
        <div>
            <div class="text-sm font-semibold text-n-900">Pratinjau Baris</div>
            <div class="text-sm text-n-600">Tinjau baris valid &amp; galat</div>
        </div>
    </li>
    <li class="rounded-[12px] border border-n-200 bg-surface p-3.5 flex items-center gap-3">
        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-n-200 text-sm font-bold text-n-800">4</span>
        <div>
            <div class="text-sm font-semibold text-n-900">Konfirmasi</div>
            <div class="text-sm text-n-600">Simpan upsert ke data master</div>
        </div>
    </li>
</ol>

<x-alert variant="info" icon="shield-check" title="Aman (Mode Upsert — Tidak Pernah Menghapus Data Lama)" class="mb-6">
    Mengonfirmasi hasil import hanya <strong>menambah atau memperbarui</strong> data dari baris yang berstatus valid. Data lama yang tidak tercantum di berkas <strong>tidak akan dihapus</strong>.
</x-alert>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <x-card title="1. Unggah File Excel / CSV">
        <form method="POST" action="{{ route('admin.imports.upload') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <x-field label="Jenis Data Master" for="imp-type" name="type" :required="true">
                <x-select id="imp-type" name="type" required>
                    @foreach ($types as $key => $info)
                        <option value="{{ $key }}">{{ $info['label'] }} ({{ $key }})</option>
                    @endforeach
                </x-select>
            </x-field>

            <x-field label="Berkas (.xlsx, .xls, .csv)" for="imp-file" name="file" :required="true" hint="Maksimal ukuran berkas 5 MB.">
                <input id="imp-file" type="file" name="file" accept=".xlsx,.xls,.csv" required
                    class="w-full rounded-[10px] border-[1.5px] border-dashed border-n-400 bg-n-50 p-3 text-sm text-n-800 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-700 file:px-3.5 file:py-2 file:text-sm file:font-semibold file:text-surface hover:file:bg-brand-800 cursor-pointer">
            </x-field>

            <x-button type="submit" variant="primary" icon="upload" class="w-full">
                Proses ke Pratinjau
            </x-button>
        </form>
    </x-card>

    <x-card title="Unduh Template Excel (.xlsx)" subtitle="Gunakan format kolom persis seperti pada template resmi berikut (5 tipe data)." class="lg:col-span-2">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            @foreach ($types as $key => $info)
                <div class="rounded-[12px] border border-n-200 bg-n-50/80 p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-base font-semibold text-n-900">{{ $info['label'] }}</div>
                        <div class="mt-1 text-sm font-mono text-n-600 truncate" title="{{ implode(', ', $info['columns']) }}">
                            Kolom: {{ implode(', ', $info['columns']) }}
                        </div>
                    </div>
                    <x-button size="sm" variant="secondary" :href="route('admin.imports.template', $key)" icon="download">
                        Template
                    </x-button>
                </div>
            @endforeach
        </div>
    </x-card>
</div>

<x-card title="Riwayat Batch Import" :padding="false">
    <x-slot:headerAction>
        <form method="POST" action="{{ route('admin.imports.prune') }}" onsubmit="return confirm('Bersihkan batch dibatalkan/gagal yang berumur lebih dari 7 hari?')">
            @csrf
            <x-button type="submit" size="sm" variant="ghost" icon="trash">Bersihkan Batch Lama</x-button>
        </form>
    </x-slot:headerAction>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-n-200 text-[0.9375rem] leading-[1.5] text-left">
            <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
                <tr>
                    <th scope="col" class="px-5 py-3.5">Batch</th>
                    <th scope="col" class="px-5 py-3.5">Tipe Data</th>
                    <th scope="col" class="px-5 py-3.5">Nama File</th>
                    <th scope="col" class="px-5 py-3.5">Status</th>
                    <th scope="col" class="px-5 py-3.5">Ringkasan Baris (Total / Valid / Galat)</th>
                    <th scope="col" class="px-5 py-3.5">Pengunggah</th>
                    <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-n-200 num-tabular">
                @forelse ($batches as $batch)
                    <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                        <td class="px-5 py-4 font-mono text-sm text-n-700">#{{ $batch->id }}</td>
                        <td class="px-5 py-4 font-semibold text-n-900">{{ $types[$batch->type]['label'] ?? $batch->type }}</td>
                        <td class="px-5 py-4 text-sm text-n-800">{{ $batch->file_name }}</td>
                        <td class="px-5 py-4">
                            <x-status-badge :status="$batch->status" />
                        </td>
                        <td class="px-5 py-4 text-sm">
                            <span class="font-semibold text-n-900">{{ $batch->total_rows }}</span> /
                            <span class="font-semibold text-ok-800">{{ $batch->valid_rows }} valid</span> /
                            <span class="font-semibold text-danger-800">{{ $batch->error_rows }} galat</span>
                        </td>
                        <td class="px-5 py-4 text-sm text-n-700">{{ $batch->user?->name }}</td>
                        <td class="px-5 py-4 text-right">
                            <x-button size="sm" variant="secondary" :href="route('admin.imports.show', $batch)" icon="eye">
                                Buka Pratinjau
                            </x-button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="sheet" title="Belum ada riwayat batch import" description="Unggah file Excel atau CSV pada panel di atas untuk memulai." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

<x-pagination :paginator="$batches" />
@endsection
