@extends('layouts.app')

@section('title', 'Buat Formulir Jurnal Kokurikuler')

@section('content')
@php
    $oldClassGroups = array_map('intval', (array) old('class_group_ids', []));
    $hasOptionalValues = filled(old('outcome')) || filled(old('obstacles')) || filled(old('participant_count_actual')) || filled(old('notes'));
@endphp

<div class="max-w-3xl mx-auto pb-28 md:pb-12">
    <x-page-header
        title="Buat Formulir Jurnal Kokurikuler"
        breadcrumb="Kokurikuler / Formulir Baru"
        subtitle="Diisi oleh masing-masing Guru Wali Kelas atau Pendamping (Fasilitator) yang melaksanakan kegiatan pembelajaran di luar kelas."
        :backHref="route('cocurricular.index')"
        backLabel="Kembali ke Daftar Kokurikuler" />

    <form id="create-cocur-form" method="POST" action="{{ route('cocurricular.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <input type="hidden" id="cocur_create_submit_action" name="submit_action" value="draft">

        <x-card title="1. Pelaksana & Identitas Kegiatan">
            <div class="space-y-5">
                {{-- Guru Pelaksana terkunci sesuai Pasal II (tanpa input teacher_id) --}}
                <x-locked-teacher
                    :teacher="$currentTeacher"
                    :isSelf="true"
                    label="Guru Pelaksana (Wali Kelas / Pendamping)"
                    helper="Tercatat otomatis sesuai akun Anda yang sedang masuk dan tidak dapat dialihkan ke guru lain." />

                <x-field label="Peran Anda dalam Kegiatan" for="facilitator_role" name="facilitator_role" :required="true" hint="{{ $homeroomClassIds !== [] ? 'Anda tercatat sebagai Guru Wali pada ' . count($homeroomClassIds) . ' rombel.' : 'Pilih Pendamping / Fasilitator jika Anda bukan guru wali rombel peserta.' }}">
                    <x-select id="facilitator_role" name="facilitator_role" required>
                        @foreach ($facilitatorRoles as $rKey => $rLabel)
                            <option value="{{ $rKey }}" @selected(old('facilitator_role', $homeroomClassIds !== [] ? 'wali_kelas' : 'pendamping') === $rKey)>{{ $rLabel }}</option>
                        @endforeach
                    </x-select>
                </x-field>

                @if ($masterActivities->isNotEmpty())
                    <x-field label="Pilih dari Master Kegiatan (Diatur Admin)" for="cocurricular_activity_id" name="cocurricular_activity_id" :optional="true" hint="Opsional: memilih master kegiatan akan mengisi otomatis judul, jenis, dan lokasi bawaan.">
                        <x-select id="cocurricular_activity_id" name="cocurricular_activity_id">
                            <option value="">-- Kegiatan Mandiri / Tulis Judul Sendiri --</option>
                            @foreach ($masterActivities as $act)
                                <option value="{{ $act->id }}"
                                    data-title="{{ $act->name }}"
                                    data-mode="{{ $act->mode }}"
                                    data-location="{{ $act->default_location }}"
                                    @selected(old('cocurricular_activity_id') == $act->id)>
                                    {{ $act->name }} ({{ $modes[$act->mode] ?? $act->mode }})
                                </option>
                            @endforeach
                        </x-select>
                    </x-field>
                @endif

                @if ($existingSessions->isNotEmpty())
                    <x-field label="Gabungkan ke Sesi Kegiatan Rekan Guru (Opsional)" for="session_id" name="session_id" :optional="true" hint="Pilih jika guru/wali kelas lain sudah mencatat kegiatan yang sama agar terhubung ke sesi yang sama.">
                        <x-select id="session_id" name="session_id">
                            <option value="">-- Buat Sesi Baru / Otomatis Sesuai Judul &amp; Waktu --</option>
                            @foreach ($existingSessions as $es)
                                <option value="{{ $es->id }}"
                                    data-title="{{ $es->title }}"
                                    data-date="{{ $es->date->toDateString() }}"
                                    data-sstart="{{ substr((string) $es->starts_at, 0, 5) }}"
                                    data-send="{{ substr((string) $es->ends_at, 0, 5) }}"
                                    data-mode="{{ $es->mode }}"
                                    data-location="{{ $es->location }}"
                                    @selected(old('session_id') == $es->id)>
                                    {{ $es->date->format('d/m/Y') }} ({{ substr((string) $es->starts_at, 0, 5) }}–{{ substr((string) $es->ends_at, 0, 5) }}) · {{ $es->title }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-field>
                @endif

                <x-field label="Judul / Nama Kegiatan" for="title" name="title" :required="true">
                    <x-input id="title" name="title" value="{{ old('title') }}" required placeholder="Contoh: Outing Class Industri Kreatif" />
                </x-field>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-field label="Jenis Pelaksanaan" for="mode" name="mode" :required="true">
                        <x-select id="mode" name="mode" required>
                            @foreach ($modes as $mKey => $mLabel)
                                <option value="{{ $mKey }}" @selected(old('mode', 'luar_sekolah') === $mKey)>{{ $mLabel }}</option>
                            @endforeach
                        </x-select>
                    </x-field>

                    <x-field label="Lokasi Kegiatan" for="location" name="location" :optional="true">
                        <x-input id="location" name="location" value="{{ old('location') }}" placeholder="Contoh: PT Telkom / Aula Sekolah" />
                    </x-field>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-field label="Tanggal Kegiatan" for="date" name="date" :required="true">
                        <x-input id="date" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required />
                    </x-field>
                    <x-field label="Waktu Mulai" for="starts_at" name="starts_at" :required="true">
                        <x-input id="starts_at" type="time" name="starts_at" value="{{ old('starts_at', '07:00') }}" required />
                    </x-field>
                    <x-field label="Waktu Selesai" for="ends_at" name="ends_at" :required="true">
                        <x-input id="ends_at" type="time" name="ends_at" value="{{ old('ends_at', '11:00') }}" required />
                    </x-field>
                </div>

                @include('cocurricular._class-group-picker', [
                    'classGroups' => $classGroups,
                    'selectedIds' => $oldClassGroups,
                    'homeroomIds' => $homeroomClassIds,
                    'label' => 'Rombel Peserta yang Didampingi',
                ])
            </div>
        </x-card>

        <x-card title="2. Laporan Pelaksanaan Kegiatan">
            <div class="space-y-5">
                <x-field label="Uraian Kegiatan Kokurikuler" for="activity" name="activity" :required="true" hint="Tuliskan rincian pelaksanaan kegiatan dan pendampingan rombel.">
                    <x-textarea id="activity" name="activity" rows="4" required placeholder="Contoh: Mendampingi rombel dalam observasi proses produksi...">{{ old('activity') }}</x-textarea>
                </x-field>

                <details class="rounded-[12px] border border-n-200 bg-n-50/80" @if($hasOptionalValues) open @endif>
                    <summary class="min-h-12 px-4 py-3 flex items-center justify-between gap-2 text-[0.9375rem] font-semibold text-n-900 cursor-pointer hover:bg-n-100 rounded-[12px]">
                        <span>Detail Tambahan (Opsional: Hasil, Kendala, Jumlah Peserta, Catatan)</span>
                        <x-icon name="chev-down" class="size-5 text-n-700 shrink-0" />
                    </summary>
                    <div class="p-4 pt-3 space-y-4 border-t border-n-200">
                        <x-field label="Hasil / Capaian Kegiatan" for="outcome" name="outcome" :optional="true">
                            <x-textarea id="outcome" name="outcome" rows="2">{{ old('outcome') }}</x-textarea>
                        </x-field>
                        <x-field label="Kendala & Tindak Lanjut" for="obstacles" name="obstacles" :optional="true">
                            <x-textarea id="obstacles" name="obstacles" rows="2">{{ old('obstacles') }}</x-textarea>
                        </x-field>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-field label="Jumlah Peserta Aktual (Angka Saja)" for="participant_count_actual" name="participant_count_actual" :optional="true" hint="Opsional; tanpa daftar nama siswa.">
                                <x-input id="participant_count_actual" type="number" min="0" name="participant_count_actual" value="{{ old('participant_count_actual') }}" />
                            </x-field>
                            <x-field label="Catatan Tambahan" for="notes" name="notes" :optional="true">
                                <x-input id="notes" name="notes" value="{{ old('notes') }}" />
                            </x-field>
                        </div>
                    </div>
                </details>
            </div>
        </x-card>

        <x-card title="2. Lampiran Bukti Kegiatan (Opsional)" subtitle="Unggah foto dokumentasi atau daftar hadir (JPG/PNG/PDF, maks. 5 berkas × 5 MB). Pratinjau gambar langsung tampil di bawah sebelum Anda mengesahkan jurnal.">
            <div class="space-y-4">
                <x-field label="Pilih Berkas Lampiran" for="cocur-attachments" name="attachments" :optional="true" hint="Klik pratinjau gambar untuk memperbesar sebelum menekan Simpan Draf atau Sahkan Jurnal.">
                    <input id="cocur-attachments" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf"
                        class="w-full rounded-[10px] border-[1.5px] border-dashed border-n-400 bg-n-50 p-3 text-sm text-n-800 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-700 file:px-3.5 file:py-2 file:text-sm file:font-semibold file:text-surface hover:file:bg-brand-800 cursor-pointer">
                </x-field>

                <div id="cocur-create-preview-wrap" class="hidden space-y-2.5 pt-2 border-t border-n-200">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-n-900">Pratinjau Lampiran Terpilih</span>
                        <button type="button" id="cocur-create-clear-att" class="text-xs font-semibold text-danger-700 hover:underline cursor-pointer">
                            Bersihkan Pilihan
                        </button>
                    </div>
                    <div id="cocur-create-preview-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-3"></div>
                </div>
            </div>
        </x-card>

        <div class="sticky bottom-16 md:bottom-0 z-20 rounded-[var(--radius-card)] border border-n-200 bg-surface/95 backdrop-blur-sm px-4 py-3.5 shadow-[var(--shadow-elevated)] grid grid-cols-1 sm:flex sm:items-center sm:justify-end gap-2.5">
            <x-button type="submit" variant="secondary" icon="save" class="w-full sm:w-auto" onclick="document.getElementById('cocur_create_submit_action').value='draft'">
                Simpan Draf
            </x-button>
            <x-button type="button" variant="primary" icon="doc-check" class="w-full sm:w-auto"
                onclick="document.getElementById('cocur_create_submit_action').value='sign'; openConfirmModal({
                    formId: 'create-cocur-form',
                    title: 'Simpan & Sahkan Jurnal Kokurikuler',
                    summary: 'Pastikan judul kegiatan, peran, rombel peserta, dan uraian kegiatan sudah sesuai.',
                    message: 'Jurnal kokurikuler akan langsung disahkan dan diteruskan ke antrean validasi Waka Kurikulum / Kepala Sekolah.',
                    submitLabel: 'Ya, Sahkan Jurnal',
                    variant: 'brand',
                    legalMode: true,
                    showNote: false
                })">
                Sahkan Jurnal
            </x-button>
        </div>
    </form>
</div>

@include('cocurricular.partials.attachment-preview')
<script>
    window.bindCocurAttachmentPreview('cocur-attachments', 'cocur-create-preview-grid', 'cocur-create-preview-wrap', 'cocur-create-clear-att');

    (function () {
        const masterSel = document.getElementById('cocurricular_activity_id');
        const sessSel = document.getElementById('session_id');
        const titleIn = document.getElementById('title');
        const modeSel = document.getElementById('mode');
        const locIn = document.getElementById('location');
        const dateIn = document.getElementById('date');
        const saIn = document.getElementById('starts_at');
        const eaIn = document.getElementById('ends_at');

        masterSel?.addEventListener('change', () => {
            const opt = masterSel.options[masterSel.selectedIndex];
            if (!masterSel.value || !opt) return;
            if (opt.dataset.title && titleIn) titleIn.value = opt.dataset.title;
            if (opt.dataset.mode && modeSel) modeSel.value = opt.dataset.mode;
            if (opt.dataset.location !== undefined && locIn) locIn.value = opt.dataset.location || '';
        });

        sessSel?.addEventListener('change', () => {
            const opt = sessSel.options[sessSel.selectedIndex];
            if (!sessSel.value || !opt) return;
            if (opt.dataset.title && titleIn) titleIn.value = opt.dataset.title;
            if (opt.dataset.date && dateIn) dateIn.value = opt.dataset.date;
            if (opt.dataset.sstart && saIn) saIn.value = opt.dataset.sstart;
            if (opt.dataset.send && eaIn) eaIn.value = opt.dataset.send;
            if (opt.dataset.mode && modeSel) modeSel.value = opt.dataset.mode;
            if (opt.dataset.location !== undefined && locIn) locIn.value = opt.dataset.location || '';
        });
    })();
</script>
@endsection
