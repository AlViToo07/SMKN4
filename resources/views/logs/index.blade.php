@extends('layouts.app')

@section('title', 'Log Pengesahan & Audit')

@section('content')
@php
    $tabs = [
        ['key' => 'signoff', 'label' => 'Signoff Logs (SHA-256)', 'href' => route('logs.index', ['tab' => 'signoff'])],
        ['key' => 'activity', 'label' => 'Activity Log Sistem', 'href' => route('logs.index', ['tab' => 'activity'])],
    ];

    $actionMeta = [
        'sign' => ['label' => 'Disahkan', 'tone' => 'brand', 'icon' => 'doc-check'],
        'resign' => ['label' => 'Disahkan Ulang', 'tone' => 'brand', 'icon' => 'doc-check'],
        'validate' => ['label' => 'Divalidasi', 'tone' => 'ok', 'icon' => 'shield-check'],
        'return' => ['label' => 'Dikembalikan', 'tone' => 'warn', 'icon' => 'uturn'],
    ];

    $roleLabels = [
        'guru' => 'Guru',
        'waka_kurikulum' => 'Waka Kurikulum',
        'kepsek' => 'Kepala Sekolah',
        'admin' => 'Administrator',
    ];
@endphp

<x-page-header
    title="Log Pengesahan &amp; Jejak Aktivitas"
    subtitle="Catatan audit bersifat append-only (permanen, hanya-baca) dengan verifikasi hash SHA-256 dokumen saat disahkan atau divalidasi.">
    <x-slot:badge>
        <x-status-badge tone="neutral" icon="lock">Hanya-Baca (Append-Only)</x-status-badge>
    </x-slot:badge>
</x-page-header>

<div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <x-tabs :items="$tabs" :active="$tab" />

    @if ($tab === 'signoff')
        <form method="GET" action="{{ route('logs.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="tab" value="signoff">
            <label for="log-action-filter" class="sr-only">Filter jenis aksi</label>
            <x-select id="log-action-filter" name="action" class="!w-auto">
                <option value="">Semua Aksi Pengesahan</option>
                <option value="sign" @selected($action === 'sign')>Disahkan (sign)</option>
                <option value="resign" @selected($action === 'resign')>Disahkan Ulang (resign)</option>
                <option value="validate" @selected($action === 'validate')>Divalidasi (validate)</option>
                <option value="return" @selected($action === 'return')>Dikembalikan (return)</option>
            </x-select>
            <x-button type="submit" variant="secondary" size="sm" icon="filter">Filter</x-button>
        </form>
    @endif
</div>

@if ($tab === 'signoff')
    <x-table caption="Log pengesahan digital SHA-256 (hanya-baca)">
        <thead class="bg-n-50 text-xs font-semibold uppercase tracking-wide text-n-600">
            <tr>
                <th scope="col" class="px-4 py-3">Waktu Server</th>
                <th scope="col" class="px-4 py-3">Pengesah &amp; Peran</th>
                <th scope="col" class="px-4 py-3">Aksi</th>
                <th scope="col" class="px-4 py-3">Dokumen &amp; IP</th>
                <th scope="col" class="px-4 py-3">Hash SHA-256</th>
                <th scope="col" class="px-4 py-3">Catatan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-n-200 text-xs">
            @forelse ($signoffLogs as $log)
                @php
                    $meta = $actionMeta[$log->action] ?? ['label' => strtoupper((string) $log->action), 'tone' => 'neutral', 'icon' => 'info'];
                    $roleText = $roleLabels[$log->role] ?? $log->role;
                @endphp
                <tr class="hover:bg-n-50/70 transition-colors">
                    <td class="px-4 py-3 text-n-600 font-mono num-tabular whitespace-nowrap">
                        {{ $log->created_at->format('d M Y H:i:s') }}
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-n-900">{{ $log->name_snapshot }}</div>
                        <div class="text-[11px] text-n-500">{{ $roleText }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <x-status-badge :tone="$meta['tone']" :icon="$meta['icon']">{{ $meta['label'] }}</x-status-badge>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-n-800">{{ $log->document_type }} #{{ $log->document_id }}</div>
                        @if ($log->ip_address)
                            <div class="text-[11px] font-mono text-n-500">IP: {{ $log->ip_address }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="inline-flex items-center gap-2">
                            <code class="font-mono bg-n-50 border border-n-200 rounded px-2 py-0.5 text-n-800">{{ substr((string) $log->content_hash, 0, 16) }}…</code>
                            <button type="button" data-copy-hash="{{ $log->content_hash }}" class="inline-flex items-center gap-1 font-semibold text-brand-700 hover:underline cursor-pointer">
                                <x-icon name="copy" class="size-3.5" />
                                <span data-copy-label>Salin</span>
                            </button>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-n-700 max-w-xs">{{ $log->note ?: '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <x-empty-state icon="list" title="Belum ada catatan pengesahan" description="Setiap aksi Sah, Sahkan Ulang, Validasi, dan Kembalikan akan tercatat di sini secara otomatis." />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-table>
    <x-pagination :paginator="$signoffLogs" />
@else
    <x-table caption="Log aktivitas sistem (hanya-baca)">
        <thead class="bg-n-50 text-xs font-semibold uppercase tracking-wide text-n-600">
            <tr>
                <th scope="col" class="px-4 py-3">Waktu</th>
                <th scope="col" class="px-4 py-3">Aktor</th>
                <th scope="col" class="px-4 py-3">Aktivitas</th>
                <th scope="col" class="px-4 py-3">Subjek</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-n-200 text-xs">
            @forelse ($activities as $act)
                <tr class="hover:bg-n-50/70 transition-colors">
                    <td class="px-4 py-3 text-n-600 font-mono num-tabular whitespace-nowrap">
                        {{ $act->created_at->format('d M Y H:i:s') }}
                    </td>
                    <td class="px-4 py-3 font-semibold text-n-900">{{ $act->causer?->name ?? 'Sistem' }}</td>
                    <td class="px-4 py-3 text-n-800">{{ $act->description }}</td>
                    <td class="px-4 py-3 font-mono text-n-500">{{ class_basename((string) $act->subject_type) }} #{{ $act->subject_id }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">
                        <x-empty-state icon="list" title="Belum ada aktivitas tercatat" description="Perubahan data master dan operasional akan direkam di sini." />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-table>
    <x-pagination :paginator="$activities" />
@endif
@endsection
