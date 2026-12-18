@extends('layouts.app')

@section('title', 'Ringkasan Sesi Kokurikuler')

@section('content')
@php
    $modes = \App\Models\CocurricularSession::MODES;
    $statuses = \App\Models\CocurricularSession::STATUSES;
@endphp

<div class="max-w-3xl mx-auto pb-12">
    <x-page-header
        title="{{ $session->title }}"
        subtitle="{{ $session->date->translatedFormat('l, d F Y') }} · {{ substr((string) $session->starts_at, 0, 5) }}–{{ substr((string) $session->ends_at, 0, 5) }} ({{ $modes[$session->mode] ?? $session->mode }})"
        :backHref="route('cocurricular.index')"
        backLabel="Kembali ke Daftar Kokurikuler">
        <x-slot:actions>
            @if ($isTeacher && ! $myJournal && $session->status !== 'cancelled')
                <x-button variant="primary" :href="route('cocurricular.create')" icon="plus">
                    Isi Jurnal Saya
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card title="Informasi Kegiatan" class="mb-6">
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="font-semibold text-n-600">Lokasi</dt>
                <dd class="mt-1 font-semibold text-n-900">{{ $modes[$session->mode] ?? $session->mode }} — {{ $session->location ?: '—' }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-n-600">Status Sesi</dt>
                <dd class="mt-1 font-semibold text-n-900">{{ $statuses[$session->status] ?? $session->status }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="font-semibold text-n-600">Rombel Peserta</dt>
                <dd class="mt-1 text-n-900">{{ $session->classGroupEntries->map(fn ($e) => $e->classGroup?->name)->filter()->implode(', ') ?: '—' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Jurnal Guru Pelaksana ({{ $session->journals->count() }})" subtitle="Setiap guru wali kelas atau pendamping mengisi jurnalnya masing-masing." :padding="false">
        <div class="divide-y divide-n-200">
            @forelse ($session->journals as $j)
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-n-50/70">
                    <div>
                        <div class="font-semibold text-n-900">{{ $j->teacher?->name ?? '—' }}</div>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <x-status-badge :tone="$j->facilitator_role === 'wali_kelas' ? 'info' : 'neutral'" icon="user">{{ $j->facilitatorRoleLabel() }}</x-status-badge>
                            <x-journal-status :status="$j->status" />
                        </div>
                    </div>
                    <x-button size="sm" variant="secondary" :href="route('cocurricular.journals.show', $j)">Buka Jurnal</x-button>
                </div>
            @empty
                <x-empty-state icon="book" title="Belum ada jurnal guru pada sesi ini" />
            @endforelse
        </div>
    </x-card>
</div>
@endsection
