{{-- Pratinjau Internal Design System SIMPJ v2 (usia 30-45, kontras tinggi, teks >= 14px, tanpa CDN) --}}
<div class="max-w-5xl mx-auto p-6 space-y-8 bg-page text-n-900">
    <x-page-header title="Pratinjau Design System SIMPJ SMKN 4" subtitle="Keterbacaan tinggi, warna teal-biru tua & aksen hangat, target sentuh lega, dan animasi halus." breadcrumb="Design System">
        <x-slot:actions>
            <x-button variant="secondary" icon="download">Sekunder</x-button>
            <x-button variant="primary" icon="plus">Aksi Utama</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-stat-card label="Jurnal Terisi Hari Ini" value="88.9%" meta="32 / 36 blok terjadwal" icon="doc-check" tone="brand" />
        <x-stat-card label="Jurnal Divalidasi" value="28" meta="Centang ganda arsip resmi" icon="check-double" tone="ok" />
        <x-stat-card label="Perlu Revisi Guru" value="2" meta="Dikembalikan dengan catatan" icon="uturn" tone="warn" />
    </div>

    <x-card title="Sistem Lencana Status (Selalu Ikon + Teks)">
        <div class="space-y-4">
            <div class="flex flex-wrap gap-2.5">
                <x-journal-status :status="null" />
                <x-journal-status status="draft" />
                <x-journal-status status="signed" />
                <x-journal-status status="validated" />
                <x-journal-status status="returned" />
            </div>
            <div class="flex flex-wrap gap-2.5">
                <x-session-status status="held" />
                <x-session-status status="replaced" />
                <x-session-status status="teacher_absent" reason="dinas" />
            </div>
            <div class="flex flex-wrap gap-2.5">
                <x-status-badge status="pending" />
                <x-status-badge status="approved" />
                <x-status-badge status="rejected" />
                <x-status-badge status="valid" />
                <x-status-badge status="error" />
            </div>
        </div>
    </x-card>

    <x-card title="Field Terkunci, Indikator Kinerja &amp; Skeleton Loading">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <x-locked-teacher :teacher="(object) ['name' => 'Budi Santoso, S.Pd', 'employee_no' => '198501012010011001']" :isSelf="true" />
            <div class="space-y-3">
                <x-progress-bar :rate="92.5" />
                <x-progress-bar :rate="66.7" />
                <x-progress-bar :rate="37.5" />
                <x-progress-bar :rate="null" />
            </div>
        </div>
        <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-skeleton :lines="2" />
            <div class="flex items-center gap-3">
                <span class="text-sm font-semibold text-n-700">Pratinjau Tooltip:</span>
                <x-tooltip text="Contoh Tooltip Sidebar" class="!inline-flex !opacity-100 !static !transform-none" />
            </div>
        </div>
    </x-card>

    <div class="space-y-3">
        <x-alert variant="info" title="Mode Aman Upsert">Contoh XI TKJ 2 — Pemrograman Web, Jam ke-3 s/d 4 di Lab Komputer 1.</x-alert>
        <x-alert variant="warn" title="Dikembalikan untuk Revisi">Mohon lengkapi uraian praktikum pada modul jaringan.</x-alert>
        <x-alert variant="danger" title="Jadwal Bentrok">Rombel XI TKJ 2 sudah terjadwal pada jam ke-3 s/d 4.</x-alert>
    </div>
</div>
