@extends('layouts.app')

@section('title', 'Log Pengesahan & Audit')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Log Pengesahan &amp; Jejak Aktivitas</h1>
        <p class="text-sm text-slate-500"><code>signoff_logs</code> bersifat append-only dengan hash SHA-256 isi dokumen saat disahkan.</p>
    </div>

    <div class="flex gap-2 text-xs font-semibold">
        <a href="{{ route('logs.index', ['tab' => 'signoff']) }}" class="px-3 py-2 rounded-lg border {{ $tab === 'signoff' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300' }}">
            Signoff Logs
        </a>
        <a href="{{ route('logs.index', ['tab' => 'activity']) }}" class="px-3 py-2 rounded-lg border {{ $tab === 'activity' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300' }}">
            Activity Log
        </a>
    </div>
</div>

@if ($tab === 'signoff')
    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Waktu</th>
                        <th class="px-4 py-3 text-left">Pengesah</th>
                        <th class="px-4 py-3 text-left">Peran</th>
                        <th class="px-4 py-3 text-left">Aksi</th>
                        <th class="px-4 py-3 text-left">Dokumen</th>
                        <th class="px-4 py-3 text-left">Hash Konten</th>
                        <th class="px-4 py-3 text-left">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($signoffLogs as $log)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-500">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $log->name_snapshot }}</td>
                            <td class="px-4 py-2.5">{{ $log->role }}</td>
                            <td class="px-4 py-2.5 font-semibold text-indigo-700">{{ $log->action }}</td>
                            <td class="px-4 py-2.5">{{ $log->document_type }} #{{ $log->document_id }}</td>
                            <td class="px-4 py-2.5 font-mono text-slate-500">{{ substr($log->content_hash, 0, 16) }}...</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $log->note ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $signoffLogs->links() }}</div>
@else
    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Waktu</th>
                        <th class="px-4 py-3 text-left">Aktor</th>
                        <th class="px-4 py-3 text-left">Deskripsi</th>
                        <th class="px-4 py-3 text-left">Subjek</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($activities as $act)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-500">{{ $act->created_at->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-2.5 font-semibold">{{ $act->causer?->name ?? 'System' }}</td>
                            <td class="px-4 py-2.5">{{ $act->description }}</td>
                            <td class="px-4 py-2.5 font-mono text-slate-500">{{ $act->subject_type }} #{{ $act->subject_id }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $activities->links() }}</div>
@endif
@endsection
