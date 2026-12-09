@extends('layouts.app')

@section('title', 'Import Excel')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Import Excel Data Master &amp; Jadwal</h1>
    <p class="text-sm text-slate-500">Alur aman: Upload &rarr; Validasi &amp; Staging (<code>import_batch_rows</code>) &rarr; Preview &rarr; Konfirmasi. Data yang tidak ada di file <strong>tidak dihapus</strong> (upsert).</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="bg-white border border-slate-200 rounded-xl p-5">
        <h2 class="font-semibold text-slate-900 mb-3">Unggah File Excel / CSV</h2>
        <form method="POST" action="{{ route('admin.imports.upload') }}" enctype="multipart/form-data" class="space-y-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Data</label>
                <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($types as $key => $info)
                        <option value="{{ $key }}">{{ $info['label'] }} ({{ $key }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">File (.xlsx, .xls, .csv)</label>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full text-xs">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700 cursor-pointer">
                Proses &amp; Preview
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white border border-slate-200 rounded-xl p-5">
        <h2 class="font-semibold text-slate-900 mb-3">Unduh Template Excel (.xlsx)</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            @foreach ($types as $key => $info)
                <div class="p-3 rounded-lg border border-slate-200 bg-slate-50 flex items-center justify-between gap-2">
                    <div>
                        <div class="font-semibold text-slate-900">{{ $info['label'] }}</div>
                        <div class="text-xs text-slate-500 font-mono truncate max-w-xs">{{ implode(', ', $info['columns']) }}</div>
                    </div>
                    <a href="{{ route('admin.imports.template', $key) }}" class="px-3 py-1.5 rounded bg-white border border-slate-300 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 shrink-0">
                        Template
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 font-semibold text-slate-900">Riwayat Batch Import</div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">ID</th>
                    <th class="px-4 py-3 text-left">Tipe</th>
                    <th class="px-4 py-3 text-left">File</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Baris (Total / Valid / Error)</th>
                    <th class="px-4 py-3 text-left">Pengunggah</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($batches as $batch)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">#{{ $batch->id }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $batch->type }}</td>
                        <td class="px-4 py-3 text-xs">{{ $batch->file_name }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs font-semibold
                                {{ $batch->status === 'confirmed' ? 'bg-emerald-100 text-emerald-800' : ($batch->status === 'preview' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                {{ strtoupper($batch->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            {{ $batch->total_rows }} /
                            <span class="text-emerald-700 font-semibold">{{ $batch->valid_rows }}</span> /
                            <span class="text-rose-700 font-semibold">{{ $batch->error_rows }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ $batch->user?->name }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.imports.show', $batch) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Buka Preview</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat import.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $batches->links() }}</div>
@endsection
