@extends('layouts.app')

@section('title', 'Buat Jurnal Pembelajaran Baru')

@section('content')
@php
    $startManual = old('schedule_id') === '' || (old('class_group_id') && ! old('schedule_id'));
    $hasOptionalValues = filled(old('method')) || filled(old('objective')) || filled(old('resources')) || filled(old('notes'));
    $isAbsentInitial = old('session_status') === 'teacher_absent' || filled(old('absence_reason')) || $errors->has('absence_reason');
@endphp

<div class="max-w-3xl mx-auto pb-28 md:pb-12">
    <x-page-header
        title="Buat Jurnal Pembelajaran Baru"
        subtitle="Pilih dari jadwal blok Anda atau isi secara mandiri untuk kelas pengganti maupun jam tambahan."
        :backHref="route('journals.index', ['date' => $date->toDateString()])"
        backLabel="Kembali ke daftar jurnal" />

    <div data-offline-banner class="hidden mb-4">
        <x-alert variant="warn" icon="cloud-off" title="Koneksi Internet Terputus">
            Isian materi dan kegiatan Anda tetap tersimpan otomatis di perangkat ini. Anda bisa menekan Simpan/Sahkan kembali saat jaringan pulih.
        </x-alert>
    </div>

    <form id="create-journal-form" method="POST" action="{{ route('journals.store') }}" data-journal-form="create" class="space-y-5">
        @csrf
        <input type="hidden" id="submit_action" name="submit_action" value="draft">

        {{-- Mode & Identitas Pengajar --}}
        <x-card title="1. Jadwal &amp; Identitas Pelaksana">
            <div class="space-y-5">
                <div class="space-y-2">
                    <span class="block text-xs font-semibold text-n-700">Pilih Cara Pengisian</span>
                    <div class="grid grid-cols-2 gap-2 rounded-[12px] bg-n-100 p-1">
                        <button type="button" data-entry-mode="schedule"
                            class="min-h-11 rounded-[9px] px-3 py-2 text-xs sm:text-sm font-semibold transition-colors cursor-pointer">
                            Dari Jadwal Blok
                        </button>
                        <button type="button" data-entry-mode="manual"
                            class="min-h-11 rounded-[9px] px-3 py-2 text-xs sm:text-sm font-semibold transition-colors cursor-pointer">
                            Isi Mandiri
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div id="schedule-picker-wrap">
                        <x-field label="Sumber Jadwal Blok" name="schedule_id" hint="Memilih jadwal otomatis mengisi rombel, mapel, jam ke-, dan ruang.">
                            <x-select id="schedule_id" name="schedule_id">
                                <option value="">-- Buat Jurnal Mandiri / Di Luar Jadwal Tetap --</option>
                                @foreach ($mySchedules as $sch)
                                    <option value="{{ $sch->id }}"
                                        data-class="{{ $sch->class_group_id }}"
                                        data-subject="{{ $sch->subject_id }}"
                                        data-pstart="{{ $sch->period_start }}"
                                        data-pend="{{ $sch->period_end }}"
                                        data-sstart="{{ substr($sch->starts_at, 0, 5) }}"
                                        data-send="{{ substr($sch->ends_at, 0, 5) }}"
                                        data-room="{{ $sch->room }}"
                                        @selected(old('schedule_id') == $sch->id)>
                                        {{ $sch->dayName() }} · {{ $sch->periodLabel() }} · {{ $sch->classGroup->name }} — {{ $sch->subject->name }}{{ $sch->teacher_id ? '' : ' (Tanpa Guru)' }}
                                    </option>
                                @endforeach
                            </x-select>
                        </x-field>
                    </div>

                    <x-field label="Tanggal Mengajar" name="date" :required="true">
                        <x-input id="date" type="date" name="date" value="{{ old('date', $date->toDateString()) }}" required data-workday-hint="create-date-workday-hint" />
                        <p id="create-date-workday-hint" class="hidden mt-1.5 rounded-lg bg-warn-50 border border-warn-100 px-3 py-2 text-xs text-warn-800"></p>
                    </x-field>
                </div>

                <div id="manual-block-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-[12px] bg-n-50 border border-n-200 p-4">
                    <x-field label="Rombongan Belajar" name="class_group_id" :required="true">
                        <x-select id="class_group_id" name="class_group_id">
                            <option value="">-- Pilih Rombel --</option>
                            @foreach ($classGroups as $cg)
                                <option value="{{ $cg->id }}" @selected(old('class_group_id') == $cg->id)>{{ $cg->name }} ({{ $cg->program->code }})</option>
                            @endforeach
                        </x-select>
                    </x-field>

                    <x-field label="Mata Pelajaran" name="subject_id" :required="true">
                        <x-select id="subject_id" name="subject_id">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}" @selected(old('subject_id') == $sub->id)>
                                    {{ $sub->name }} (Kls {{ $sub->grade }} / {{ $sub->program?->code ?? 'Umum' }})
                                </option>
                            @endforeach
                        </x-select>
                    </x-field>

                    <div class="space-y-1.5">
                        <label for="period_start" class="block text-xs font-semibold text-n-700">Jam ke- (Mulai – Selesai)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <x-input type="number" id="period_start" name="period_start" min="1" max="15" value="{{ old('period_start', 1) }}" aria-label="Jam pelajaran mulai" />
                            <x-input type="number" id="period_end" name="period_end" min="1" max="15" value="{{ old('period_end', 2) }}" aria-label="Jam pelajaran selesai" />
                        </div>
                        @error('period_start')<p class="text-xs font-medium text-danger-700">{{ $message }}</p>@enderror
                        @error('period_end')<p class="text-xs font-medium text-danger-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="starts_at" class="block text-xs font-semibold text-n-700">Waktu (Mulai – Selesai)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <x-input type="time" id="starts_at" name="starts_at" value="{{ old('starts_at', '07:00') }}" aria-label="Waktu mulai" />
                            <x-input type="time" id="ends_at" name="ends_at" value="{{ old('ends_at', '08:30') }}" aria-label="Waktu selesai" />
                        </div>
                        @error('starts_at')<p class="text-xs font-medium text-danger-700">{{ $message }}</p>@enderror
                        @error('ends_at')<p class="text-xs font-medium text-danger-700">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Guru Pelaksana Aktual WAJIB read-only (Pasal II, tanpa input teacher_id) --}}
                <x-locked-teacher
                    :teacher="$currentTeacher"
                    :isSelf="true"
                    helper="Tercatat otomatis dari akun Anda yang sedang masuk dan tidak dapat diubah ke guru lain." />
            </div>
        </x-card>

        {{-- Pelaksanaan & Materi Inti --}}
        <x-card title="2. Status Sesi &amp; Catatan Pembelajaran">
            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-field label="Status Sesi Pembelajaran" name="session_status" :required="true">
                        <x-select id="session_status" name="session_status">
                            @foreach ($sessionStatuses as $key => $label)
                                <option value="{{ $key }}" @selected(old('session_status', 'held') === $key)>{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </x-field>

                    <x-field label="Ruang / Bengkel / Lab Aktual" name="room" :optional="true">
                        <x-input id="room" name="room" value="{{ old('room') }}" placeholder="Contoh: Lab Komputer 1 / Bengkel TM 1" />
                    </x-field>
                </div>

                <div id="absence-reason-wrap" class="{{ $isAbsentInitial ? '' : 'hidden' }} rounded-[12px] border border-warn-100 bg-warn-50 p-4">
                    <x-field label="Alasan Guru Berhalangan" name="absence_reason" :required="true" hint="Wajib dipilih ketika status sesi adalah Guru Berhalangan.">
                        <x-select id="absence_reason" name="absence_reason">
                            <option value="">-- Pilih Alasan Berhalangan --</option>
                            @foreach ($absenceReasons as $key => $label)
                                <option value="{{ $key }}" @selected(old('absence_reason') === $key)>{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </x-field>
                </div>

                <x-field label="Materi / Topik Pembelajaran" name="topic" :required="true" hint="Isi ringkas pokok bahasan yang diajarkan pada pertemuan ini.">
                    <x-input id="topic" name="topic" value="{{ old('topic') }}" placeholder="Contoh: Pemrograman Web — Routing & Controller" />
                </x-field>

                <x-field label="Uraian Kegiatan Pembelajaran" name="activity" :required="true">
                    <x-textarea id="activity" name="activity" rows="4" placeholder="Jelaskan aktivitas pembelajaran, praktik bengkel, atau penugasan yang berlangsung...">{{ old('activity') }}</x-textarea>
                </x-field>

                {{-- Field Opsional Dilipat Secara Default --}}
                <details class="rounded-[12px] border border-n-200 bg-n-50/70" @if($hasOptionalValues) open @endif>
                    <summary class="min-h-11 px-4 py-3 flex items-center justify-between gap-2 text-xs font-semibold text-n-800 cursor-pointer hover:bg-n-100/70 rounded-[12px]">
                        <span>Detail Tambahan Pembelajaran (Opsional: Metode, Tujuan, Media, Catatan)</span>
                        <x-icon name="chev-down" class="size-4 text-n-600" />
                    </summary>
                    <div class="p-4 pt-2 space-y-4 border-t border-n-200">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-field label="Metode Pembelajaran" name="method" :optional="true">
                                <x-input id="method" name="method" value="{{ old('method') }}" placeholder="Contoh: Praktik Lab / Diskusi" />
                            </x-field>
                            <x-field label="Media / Sumber Belajar" name="resources" :optional="true">
                                <x-input id="resources" name="resources" value="{{ old('resources') }}" placeholder="Contoh: Modul Ajar, Jobsheet, PC Lab" />
                            </x-field>
                        </div>

                        <x-field label="Tujuan Pembelajaran" name="objective" :optional="true">
                            <x-textarea id="objective" name="objective" rows="2" placeholder="Capaian pembelajaran yang diharapkan...">{{ old('objective') }}</x-textarea>
                        </x-field>

                        <x-field label="Catatan Tambahan" name="notes" :optional="true">
                            <x-textarea id="notes" name="notes" rows="2" placeholder="Kendala alat, catatan perpindahan ruang, dsb...">{{ old('notes') }}</x-textarea>
                        </x-field>
                    </div>
                </details>
            </div>
        </x-card>

        {{-- Sticky Bottom Action Bar (Jempol-friendly) --}}
        <div class="sticky bottom-16 md:bottom-0 z-20 rounded-[14px] border border-n-200 bg-surface/95 backdrop-blur-sm px-4 py-3 shadow-[var(--shadow-elevated)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-xs text-n-500">
                <x-icon name="save" class="size-4 text-n-500" />
                <span data-autosave-status>Ketik untuk menyimpan cadangan draf lokal otomatis</span>
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-2.5">
                <x-button type="submit" variant="secondary" icon="save" onclick="document.getElementById('submit_action').value='draft'">
                    Simpan Draf
                </x-button>

                <x-button type="button" variant="primary" icon="doc-check"
                    onclick="document.getElementById('submit_action').value='sign'; openConfirmModal({
                        formId: 'create-journal-form',
                        title: 'Simpan & Sahkan Jurnal Baru',
                        summary: 'Pastikan rombel, mata pelajaran, materi, dan uraian kegiatan sudah sesuai.',
                        message: 'Jurnal baru akan langsung disahkan dan masuk ke antrean validasi Waka Kurikulum / Kepala Sekolah.',
                        submitLabel: 'Ya, Simpan & Sahkan',
                        variant: 'brand',
                        legalMode: true,
                        showNote: false
                    })">
                    Sahkan Jurnal
                </x-button>
            </div>
        </div>
    </form>
</div>

<script>
    (function () {
        const scheduleSelect = document.getElementById('schedule_id');
        const manualWrap = document.getElementById('manual-block-fields');
        const pickerWrap = document.getElementById('schedule-picker-wrap');
        const modeBtns = document.querySelectorAll('[data-entry-mode]');
        const sessionSelect = document.getElementById('session_status');
        const absenceWrap = document.getElementById('absence-reason-wrap');

        let currentMode = @json($startManual) ? 'manual' : 'schedule';

        function applyModeButtons() {
            modeBtns.forEach((btn) => {
                const active = btn.getAttribute('data-entry-mode') === currentMode;
                btn.classList.toggle('bg-surface', active);
                btn.classList.toggle('text-brand-800', active);
                btn.classList.toggle('shadow-xs', active);
                btn.classList.toggle('text-n-600', !active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            if (pickerWrap) {
                pickerWrap.classList.toggle('hidden', currentMode === 'manual');
            }
        }

        function syncScheduleSelection() {
            if (!scheduleSelect) return;
            const opt = scheduleSelect.options[scheduleSelect.selectedIndex];
            if (scheduleSelect.value !== '' && opt) {
                document.getElementById('class_group_id').value = opt.dataset.class || '';
                document.getElementById('subject_id').value = opt.dataset.subject || '';
                document.getElementById('period_start').value = opt.dataset.pstart || '1';
                document.getElementById('period_end').value = opt.dataset.pend || '2';
                document.getElementById('starts_at').value = opt.dataset.sstart || '07:00';
                document.getElementById('ends_at').value = opt.dataset.send || '08:30';
                if (opt.dataset.room) {
                    document.getElementById('room').value = opt.dataset.room;
                }
                manualWrap?.classList.add('opacity-70');
            } else {
                manualWrap?.classList.remove('opacity-70');
            }
        }

        function syncAbsenceVisibility() {
            if (!sessionSelect || !absenceWrap) return;
            const isAbsent = sessionSelect.value === 'teacher_absent';
            absenceWrap.classList.toggle('hidden', !isAbsent);
        }

        modeBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                currentMode = btn.getAttribute('data-entry-mode') || 'schedule';
                if (currentMode === 'manual' && scheduleSelect) {
                    scheduleSelect.value = '';
                    syncScheduleSelection();
                }
                applyModeButtons();
            });
        });

        scheduleSelect?.addEventListener('change', syncScheduleSelection);
        sessionSelect?.addEventListener('change', syncAbsenceVisibility);

        applyModeButtons();
        syncScheduleSelection();
        syncAbsenceVisibility();
    })();
</script>
@endsection
