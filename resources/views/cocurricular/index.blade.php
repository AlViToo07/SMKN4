@extends('layouts.app')

@section('title', 'Jurnal Kokurikuler')

@section('content')
<x-page-header
    title="Jurnal Kegiatan Kokurikuler"
    breadcrumb="Kokurikuler"
    subtitle="{{ $isTeacher && ! $isMonitor ? 'Buat dan isi formulir kokurikuler sebagai Guru Wali Kelas atau Pendamping / Fasilitator kegiatan di luar kelas.' : 'Pantau dan validasi jurnal kegiatan kokurikuler yang dibuat oleh guru wali kelas maupun pendamping.' }}">
    <x-slot:actions>
        @role('guru')
            <x-button variant="primary" :href="route('cocurricular.create')" icon="plus">
                Buat Jurnal Kokurikuler
            </x-button>
        @endrole
        @if ($isMonitor)
            <x-button variant="success" :href="route('journals.validation', ['document_type' => 'cocurricular_journal'])" icon="check-double">
                Antrean Validasi
            </x-button>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="mb-5">
    <x-tabs :items="[
        ['key' => 'reguler', 'label' => 'Pelajaran & Perwalian', 'href' => route('journals.index')],
        ['key' => 'kokurikuler', 'label' => 'Kegiatan Kokurikuler', 'href' => route('cocurricular.index')],
    ]" active="kokurikuler" />
</div>

<x-filter-bar>
    <form method="GET" action="{{ route('cocurricular.index') }}" class="flex flex-wrap items-center gap-3">
        <div class="min-w-[170px]">
            <label for="cocur-status" class="sr-only">Filter status jurnal</label>
            <x-select id="cocur-status" name="status">
                <option value="all">Semua Status Jurnal</option>
                <option value="draft" @selected($statusFilter === 'draft')>Draf</option>
                <option value="signed" @selected($statusFilter === 'signed')>Disahkan</option>
                <option value="validated" @selected($statusFilter === 'validated')>Divalidasi</option>
                <option value="returned" @selected($statusFilter === 'returned')>Dikembalikan</option>
            </x-select>
        </div>
        <div class="min-w-[170px]">
            <label for="cocur-mode" class="sr-only">Filter jenis tempat</label>
            <x-select id="cocur-mode" name="mode">
                <option value="all">Semua Lokasi Jenis</option>
                @foreach ($modes as $mKey => $mLabel)
                    <option value="{{ $mKey }}" @selected($modeFilter === $mKey)>{{ $mLabel }}</option>
                @endforeach
            </x-select>
        </div>
        <x-button type="submit" variant="secondary" icon="filter">Terapkan Filter</x-button>
    </form>
</x-filter-bar>

@if ($journals->isEmpty())
    <x-card>
        <x-empty-state icon="users" title="Belum ada jurnal kegiatan kokurikuler" description="{{ $isTeacher && ! $isMonitor ? 'Gunakan tombol Buat Jurnal Kokurikuler untuk mencatat kegiatan sebagai guru wali kelas atau pendamping.' : 'Belum ada guru yang mengirim jurnal kokurikuler pada filter ini.' }}">
            @role('guru')
                <x-button variant="primary" :href="route('cocurricular.create')" icon="plus">
                    Buat Jurnal Kokurikuler
                </x-button>
            @endrole
        </x-empty-state>
    </x-card>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        @foreach ($journals as $j)
            @php
                $isOwner = $currentTeacher && (int) $j->teacher_id === (int) $currentTeacher->id;
                $canOwnerEdit = $isOwner && $j->isEditable();
            @endphp
            <x-card :interactive="true" class="flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-brand-700 num-tabular">
                            {{ $j->date->translatedFormat('D, d M Y') }} · {{ substr((string) $j->starts_at, 0, 5) }}–{{ substr((string) $j->ends_at, 0, 5) }}
                        </span>
                        <x-journal-status :status="$j->status" />
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-n-900 leading-snug">{{ $j->title }}</h3>
                        <p class="mt-1 text-sm text-n-600">
                            {{ $modes[$j->mode] ?? $j->mode }} · {{ $j->location ?: 'Lokasi tidak diisi' }}
                        </p>
                    </div>

                    <div class="text-sm text-n-800 space-y-1.5">
                        <div>
                            <span class="font-semibold text-n-600">Pelaksana:</span>
                            <span class="font-semibold">{{ $j->teacher?->name ?? '—' }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-status-badge :tone="$j->facilitator_role === 'wali_kelas' ? 'info' : 'neutral'" icon="user">
                                {{ $j->facilitatorRoleLabel() }}
                            </x-status-badge>
                        </div>
                        <div>
                            <span class="font-semibold text-n-600">Rombel:</span>
                            {{ implode(', ', $j->class_group_names ?? []) ?: '—' }}
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-t border-n-200">
                    <x-button
                        :variant="$canOwnerEdit ? ($j->status === 'returned' ? 'warn' : 'primary') : ($isMonitor && $j->status === 'signed' ? 'success' : 'secondary')"
                        :href="route('cocurricular.journals.show', $j)"
                        class="w-full"
                        icon="{{ $canOwnerEdit ? 'pencil' : 'eye' }}">
                        {{ $canOwnerEdit ? ($j->status === 'returned' ? 'Revisi Jurnal' : 'Lanjutkan / Sah Jurnal') : ($isMonitor && $j->status === 'signed' ? 'Pantau & Validasi' : 'Lihat Detail') }}
                    </x-button>
                </div>
            </x-card>
        @endforeach
    </div>

    <x-pagination :paginator="$journals" />
@endif
@endsection
