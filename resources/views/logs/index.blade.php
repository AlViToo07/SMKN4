@extends('layouts.app')

@section('title', 'Log Pengesahan & Audit')

@section('content')
@php
    $tabs = [
        ['key' => 'signoff', 'label' => 'Signoff Logs (SHA-256)', 'href' => route('logs.index', ['tab' => 'signoff'])],
        ['key' => 'activity', 'label' => 'Activity Log Sistem', 'href' => route('logs.index', ['tab' => 'activity'])],
    ];

    $actionMeta = [
        'sign' => ['label' => 'Disahkan', 'tone' => 'info', 'icon' => 'doc-check'],
        'resign' => ['label' => 'Disahkan Ulang', 'tone' => 'info', 'icon' => 'doc-check'],
        'validate' => ['label' => 'Divalidasi', 'tone' => 'ok', 'icon' => 'check-double'],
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
    title="Log Pengesahan & Jejak Aktivitas"
    breadcrumb="Log Audit & Sah"
    subtitle="Catatan audit bersifat permanen (append-only, hanya-baca) dengan verifikasi hash SHA-256 dokumen saat disahkan atau divalidasi.">
    <x-slot:badge>
        <x-status-badge tone="neutral" icon="lock">Hanya-Baca (Append-Only)</x-status-badge>
    </x-slot:badge>
</x-page-header>

<div class="mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
    <x-tabs :items="$tabs" :active="$tab" />

    <form method="GET" action="{{ route('logs.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @if ($tab === 'signoff')
            <label for="log-doctype-filter" class="sr-only">Filter tipe dokumen</label>
            <x-select id="log-doctype-filter" name="document_type" class="!w-auto">
                <option value="">Semua Tipe Dokumen</option>
                @foreach (($documentTypes ?? []) as $dtKey => $dtLabel)
                    <option value="{{ $dtKey }}" @selected($docType === $dtKey)>{{ $dtLabel }}</option>
                @endforeach
            </x-select>
            <label for="log-action-filter" class="sr-only">Filter jenis aksi</label>
            <x-select id="log-action-filter" name="action" class="!w-auto">
                <option value="">Semua Aksi Pengesahan</option>
                <option value="sign" @selected($action === 'sign')>Disahkan (sign)</option>
                <option value="resign" @selected($action === 'resign')>Disahkan Ulang (resign)</option>
                <option value="validate" @selected($action === 'validate')>Divalidasi (validate)</option>
                <option value="return" @selected($action === 'return')>Dikembalikan (return)</option>
            </x-select>
        @endif
        <label for="log-from" class="sr-only">Dari tanggal</label>
        <x-input id="log-from" type="date" name="from" value="{{ $from ?? '' }}" class="!w-auto" />
        <label for="log-to" class="sr-only">Sampai tanggal</label>
        <x-input id="log-to" type="date" name="to" value="{{ $to ?? '' }}" class="!w-auto" />
        <label for="log-search" class="sr-only">Cari aktor, catatan, atau hash</label>
        <x-input id="log-search" name="q" value="{{ $search ?? '' }}" placeholder="Cari aktor / catatan..." class="!w-44" />
        <x-button type="submit" variant="secondary" size="sm" icon="filter">Filter</x-button>
        @if (! empty($docType) || ! empty($action) || ! empty($from) || ! empty($to) || ! empty($search))
            <x-button variant="ghost" size="sm" :href="route('logs.index', ['tab' => $tab])">Reset</x-button>
        @endif
    </form>
</div>

@if ($tab === 'signoff')
    <x-table caption="Log pengesahan digital SHA-256 (hanya-baca)">
        <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
            <tr>
                <th scope="col" class="px-4 py-3.5">Waktu Server</th>
                <th scope="col" class="px-4 py-3.5">Pengesah &amp; Peran</th>
                <th scope="col" class="px-4 py-3.5">Aksi</th>
                <th scope="col" class="px-4 py-3.5">Dokumen &amp; IP</th>
                <th scope="col" class="px-4 py-3.5">Hash SHA-256</th>
                <th scope="col" class="px-4 py-3.5">Catatan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-n-200 text-sm">
            @forelse ($signoffLogs as $log)
                @php
                    $meta = $actionMeta[$log->action] ?? ['label' => strtoupper((string) $log->action), 'tone' => 'neutral', 'icon' => 'info'];
                    $roleText = $roleLabels[$log->role] ?? $log->role;
                @endphp
                <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                    <td class="px-3.5 py-3.5 text-n-700 font-mono num-tabular whitespace-nowrap text-xs sm:text-sm">
                        {{ $log->created_at->translatedFormat('d M Y H:i:s') }} WIB
                    </td>
                    <td class="px-3.5 py-3.5">
                        <div class="font-semibold text-n-900">{{ $log->name_snapshot }}</div>
                        <div class="text-sm text-n-600">{{ $roleText }}</div>
                    </td>
                    <td class="px-3.5 py-3.5 whitespace-nowrap">
                        <x-status-badge :tone="$meta['tone']" :icon="$meta['icon']">{{ $meta['label'] }}</x-status-badge>
                    </td>
                    <td class="px-3.5 py-3.5">
                        <div class="font-medium text-n-900">{{ $log->document_type }} #{{ $log->document_id }}</div>
                        @if ($log->ip_address)
                            <div class="text-sm font-mono text-n-600">IP: {{ $log->ip_address }}</div>
                        @endif
                    </td>
                    <td class="px-3.5 py-3.5 whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5">
                            <code class="font-mono text-xs sm:text-sm bg-n-50 border border-n-200 rounded px-2 py-1 text-n-900">{{ substr((string) $log->content_hash, 0, 14) }}…</code>
                            <button type="button" data-copy-hash="{{ $log->content_hash }}" class="min-h-10 inline-flex items-center gap-1 px-2 rounded-lg font-semibold text-brand-700 hover:bg-brand-50 hover:underline cursor-pointer">
                                <x-icon name="copy" class="size-4" />
                                <span data-copy-label>Salin</span>
                            </button>
                        </div>
                    </td>
                    <td class="px-3.5 py-3.5 text-n-800 max-w-xs">{{ $log->note ?: '—' }}</td>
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
        <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
            <tr>
                <th scope="col" class="px-4 py-3.5">Waktu</th>
                <th scope="col" class="px-4 py-3.5">Aktor</th>
                <th scope="col" class="px-4 py-3.5">Aktivitas</th>
                <th scope="col" class="px-4 py-3.5">Subjek</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-n-200 text-sm">
            @forelse ($activities as $act)
                <tr class="hover:bg-brand-50/40 transition-colors duration-150">
                    <td class="px-4 py-3.5 text-n-700 font-mono num-tabular whitespace-nowrap">
                        {{ $act->created_at->translatedFormat('d M Y H:i:s') }} WIB
                    </td>
                    <td class="px-4 py-3.5 font-semibold text-n-900">{{ $act->causer?->name ?? 'Sistem' }}</td>
                    <td class="px-4 py-3.5 text-n-800">{{ $act->description }}</td>
                    <td class="px-4 py-3.5 font-mono text-n-600">{{ class_basename((string) $act->subject_type) }} #{{ $act->subject_id }}</td>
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
