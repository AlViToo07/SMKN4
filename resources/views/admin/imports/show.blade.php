@extends('layouts.app')

@section('title', 'Preview Import #' . $batch->id)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <a href="{{ route('admin.imports.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">&larr; Kembali ke Import Excel</a>
        <h1 class="text-2xl font-bold text-slate-900 mt-1">Preview Batch #{{ $batch->id }} ({{ $typeInfo['label'] ?? $batch->type }})</h1>
        <p class="text-sm text-slate-500">
            File: {{ $batch->file_name }} &bull; Total: {{ $batch->total_rows }} &bull;
            Valid: <span class="text-emerald-700 font-semibold">{{ $batch->valid_rows }}</span> &bull;
            Error: <span class="text-rose-700 font-semibold">{{ $batch->error_rows }}</span>
        </p>
    </div>

    @if ($batch->status === 'preview')
        <div class="flex gap-2">
            <form method="POST" action="{{ route('admin.imports.cancel', $batch) }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 cursor-pointer">
                    Batalkan
                </button>
            </form>
            @if ($batch->valid_rows > 0)
                <form method="POST" action="{{ route('admin.imports.confirm', $batch) }}">
                    @csrf
                    <button type="submit" class="px-5 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 cursor-pointer">
                        Konfirmasi &amp; Tulis {{ $batch->valid_rows }} Baris Valid
                    </button>
                </form>
            @endif
        </div>
    @else
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-200 text-slate-700">STATUS: {{ strtoupper($batch->status) }}</span>
    @endif
</div>

<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Baris</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Payload Staging</th>
                    <th class="px-4 py-3 text-left">Pesan Error</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($rows as $row)
                    <tr class="{{ $row->status === 'error' ? 'bg-rose-50/60' : '' }}">
                        <td class="px-4 py-2.5 font-mono">{{ $row->row_no }}</td>
                        <td class="px-4 py-2.5">
                            <span class="px-2 py-0.5 rounded font-semibold {{ $row->status === 'valid' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ strtoupper($row->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5 font-mono text-slate-700">{{ json_encode($row->payload, JSON_UNESCAPED_UNICODE) }}</td>
                        <td class="px-4 py-2.5 text-rose-700 font-medium">{{ $row->error_message ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
