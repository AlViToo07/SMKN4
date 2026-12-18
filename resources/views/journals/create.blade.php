@extends('layouts.app')

@section('title', 'Buat Jurnal Pembelajaran Baru')

@section('content')
@php
    $startManual = old('schedule_id') === '' || (old('class_group_id') && ! old('schedule_id'));
    $hasOptionalValues = filled(old('method')) || filled(old('objective')) || filled(old('resources')) || filled(old('notes'));
    $initialSession = old('session_status', 'held');
    $isAbsentInitial = \App\Support\SessionStatus::requiresReason($initialSession) || filled(old('absence_reason')) || $errors->has('absence_reason');
    $isActivityInitial = \App\Support\SessionStatus::requiresSessionLink($initialSession) || filled(old('cocurricular_session_id')) || $errors->has('cocurricular_session_id');
    $sessionClientRules = \App\Support\SessionStatus::clientRules();
@endphp

<div class="max-w-3xl mx-auto pb-28 md:pb-12">
    <x-page-header
        title="Buat Jurnal Pembelajaran Baru"
        subtitle="Pilih dari jadwal blok Anda atau isi secara mandiri untuk kelas pengganti maupun jam tambahan."
        :backHref="route('journals.index', ['date' => $date->toDateString()])"
        backLabel="Kembali ke Daftar Jurnal" />

    <div data-offline-banner class="hidden mb-5">
        <x-alert variant="warn" icon="cloud-off" title="Koneksi Internet Terputus">
            Isian materi dan kegiatan Anda tetap tersimpan otomatis di perangkat ini. Anda bisa menekan tombol Simpan atau Sahkan kembali saat jaringan pulih.
        </x-alert>
    </div>

    <form id="create-journal-form" method="POST" action="{{ route('journals.store') }}" data-journal-form="create" class="space-y-6">
        @csrf
        <input type="hidden" id="submit_action" name="submit_action" value="draft">

        {{-- Bagian 1: Jadwal & Identitas --}}
        <x-card title="1. Jadwal & Identitas Pelaksana">
            <div class="space-y-5">
                <div class="space-y-2">
                    <span class="block text-[0.9375rem] font-semibold text-n-800">Pilih Cara Pengisian</span>
                    <div class="grid grid-cols-2 gap-2 rounded-[12px] bg-n-100 p-1.5">
                        <button type="button" data-entry-mode="schedule"
                            class="min-h-12 rounded-[9px] px-3 py-2 text-sm sm:text-[0.9375rem] font-semibold transition-colors cursor-pointer">
                            Dari Jadwal Blok
                        </button>
                        <button type="button" data-entry-mode="manual"
                            class="min-h-12 rounded-[9px] px-3 py-2 text-sm sm:text-[0.9375rem] font-semibold transition-colors cursor-pointer">
                            Isi Mandiri
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5">
                    <div id="schedule-picker-wrap">
                        <x-field label="Sumber Jadwal Blok" for="schedule_id" name="schedule_id" hint="Memilih jadwal otomatis mengisi rombel, mapel, jam ke-, dan ruang.">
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
                                        {{ $sch->isPerwalian() ? '[Perwalian] ' : '' }}{{ $sch->dayName() }} · {{ $sch->periodLabel() }} · {{ $sch->classGroup->name }} — {{ $sch->subject->name }}{{ $sch->teacher_id ? '' : ' (Tanpa Guru)' }}
                                    </option>
                                @endforeach
                            </x-select>
                        </x-field>
                    </div>

                    <x-field label="Tanggal Mengajar" for="date" name="date" :required="true">
                        <x-input id="date" type="date" name="date" value="{{ old('date', $date->toDateString()) }}" required data-workday-hint="create-date-workday-hint" />
                        <p id="create-date-workday-hint" class="hidden mt-2 rounded-lg bg-warn-50 border border-warn-600/30 px-3.5 py-2.5 text-sm font-medium text-warn-800"></p>
                    </x-field>
                </div>

                <div id="manual-block-fields" class="grid grid-cols-1 gap-4 rounded-[12px] bg-n-50 border border-n-200 p-4">
                    <x-field label="Rombongan Belajar" for="class_group_id" name="class_group_id" :required="true">
                        <x-select id="class_group_id" name="class_group_id">
                            <option value="">-- Pilih Rombel --</option>
                            @foreach ($classGroups as $cg)
                                <option value="{{ $cg->id }}" @selected(old('class_group_id') == $cg->id)>{{ $cg->name }} ({{ $cg->program->code }})</option>
                            @endforeach
                        </x-select>
                    </x-field>

                    <x-field label="Mata Pelajaran" for="subject_id" name="subject_id" :required="true">
                        <x-select id="subject_id" name="subject_id">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}" @selected(old('subject_id') == $sub->id)>
                                    {{ $sub->name }} (Kls {{ $sub->grade }} / {{ $sub->program?->code ?? 'Umum' }})
                                </option>
                            @endforeach
                        </x-select>
                    </x-field>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <label for="period_start" class="block text-[0.9375rem] font-semibold text-n-800">Jam ke- (Mulai – Selesai)</label>
                            <div class="grid grid-cols-2 gap-2.5">
                                <x-input type="number" id="period_start" name="period_start" min="1" max="15" value="{{ old('period_start', 1) }}" aria-label="Jam pelajaran mulai" />
                                <x-input type="number" id="period_end" name="period_end" min="1" max="15" value="{{ old('period_end', 2) }}" aria-label="Jam pelajaran selesai" />
                            </div>
                            @error('period_start')<p class="text-sm font-semibold text-danger-700">{{ $message }}</p>@enderror
                            @error('period_end')<p class="text-sm font-semibold text-danger-700">{{ $message }}</p>@enderror
                        </div>

                        <div class="space-y-2">
                            <label for="starts_at" class="block text-[0.9375rem] font-semibold text-n-800">Waktu (Mulai – Selesai)</label>
                            <div class="grid grid-cols-2 gap-2.5">
                                <x-input type="time" id="starts_at" name="starts_at" value="{{ old('starts_at', '07:00') }}" aria-label="Waktu mulai" />
                                <x-input type="time" id="ends_at" name="ends_at" value="{{ old('ends_at', '08:30') }}" aria-label="Waktu selesai" />
                            </div>
                            @error('starts_at')<p class="text-sm font-semibold text-danger-700">{{ $message }}</p>@enderror
                            @error('ends_at')<p class="text-sm font-semibold text-danger-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                {{-- Guru Pelaksana Aktual WAJIB read-only (Pasal II, tanpa input teacher_id) --}}
                <x-locked-teacher
                    :teacher="$currentTeacher"
                    :isSelf="true"
                    helper="Tercatat otomatis dari akun Anda yang sedang masuk dan tidak dapat diubah ke guru lain." />
            </div>
        </x-card>

        {{-- Bagian 2: Pelaksanaan & Materi (Satu kolom lega untuk pengisian di ponsel) --}}
        <x-card title="2. Status Sesi & Catatan Pembelajaran">
            <div class="space-y-5">
                <x-field label="Status Sesi Pembelajaran" for="session_status" name="session_status" :required="true">
                    <x-select id="session_status" name="session_status">
                        @foreach ($sessionStatuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('session_status', 'held') === $key)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                </x-field>

                <div id="absence-reason-wrap" class="{{ $isAbsentInitial ? '' : 'hidden' }} rounded-[12px] border border-warn-600/35 bg-warn-50 p-4">
                    <x-field label="Alasan Guru Berhalangan" for="absence_reason" name="absence_reason" :required="true" hint="Wajib dipilih ketika status sesi adalah Guru Berhalangan.">
                        <x-select id="absence_reason" name="absence_reason">
                            <option value="">-- Pilih Alasan Berhalangan --</option>
                            @foreach ($absenceReasons as $key => $label)
                                <option value="{{ $key }}" @selected(old('absence_reason') === $key)>{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </x-field>
                </div>

                <div id="cocurricular-session-wrap" class="{{ $isActivityInitial ? '' : 'hidden' }} rounded-[12px] border border-brand-200 bg-brand-50/70 p-4 space-y-2">
                    <x-field label="Tautan Sesi Kokurikuler" for="cocurricular_session_id" name="cocurricular_session_id" :required="true" hint="Pilih sesi kokurikuler pada tanggal, rombel, dan jam yang beririsan. Materi & uraian tidak wajib diisi.">
                        <x-select id="cocurricular_session_id" name="cocurricular_session_id">
                            <option value="">-- Pilih Sesi Kokurikuler --</option>
                            @foreach (($cocurricularSessions ?? collect()) as $cs)
                                <option value="{{ $cs->id }}"
                                    data-date="{{ $cs->date->toDateString() }}"
                                    data-cgs="{{ $cs->classGroupEntries->pluck('class_group_id')->implode(',') }}"
                                    data-start="{{ substr((string) $cs->starts_at, 0, 5) }}"
                                    data-end="{{ substr((string) $cs->ends_at, 0, 5) }}"
                                    @selected(old('cocurricular_session_id') == $cs->id)>
                                    {{ $cs->date->format('d/m/Y') }} ({{ substr((string) $cs->starts_at, 0, 5) }}–{{ substr((string) $cs->ends_at, 0, 5) }}) · {{ $cs->title }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-field>
                </div>

                <div id="topic-activity-hint" class="{{ $isActivityInitial ? '' : 'hidden' }} text-sm font-medium text-brand-800">
                    Untuk status Kelas Mengikuti Kegiatan, materi &amp; uraian kegiatan bersifat opsional.
                </div>

                <x-field label="Ruang / Bengkel / Lab Aktual" for="room" name="room" :optional="true" hint="Contoh: Lab Komputer 1 atau Bengkel TM 1.">
                    <x-input id="room" name="room" value="{{ old('room') }}" placeholder="Contoh: Lab Komputer 1" />
                </x-field>

                <x-field label="Materi / Topik Pembelajaran" for="topic" name="topic" :optional="$isActivityInitial" hint="Tuliskan pokok bahasan atau kompetensi yang diajarkan hari ini.">
                    <x-input id="topic" name="topic" value="{{ old('topic') }}" placeholder="Contoh: Pengukuran Mikrometer & Jangka Sorong" />
                </x-field>

                <x-field label="Uraian Kegiatan Pembelajaran" for="activity" name="activity" :optional="$isActivityInitial" hint="Jelaskan singkat jalannya kegiatan atau praktik yang berlangsung di kelas/bengkel.">
                    <x-textarea id="activity" name="activity" rows="4" placeholder="Contoh: Pembukaan, demonstrasi penggunaan alat ukur, lalu praktik kerja kelompok...">{{ old('activity') }}</x-textarea>
                </x-field>

                {{-- Bagian Opsional Dilipat Secara Default --}}
                <details class="rounded-[12px] border border-n-200 bg-n-50/80" @if($hasOptionalValues) open @endif>
                    <summary class="min-h-12 px-4 py-3 flex items-center justify-between gap-2 text-[0.9375rem] font-semibold text-n-900 cursor-pointer hover:bg-n-100 rounded-[12px]">
                        <span>Detail Tambahan Pembelajaran (Opsional: Metode, Tujuan, Media, Catatan)</span>
                        <x-icon name="chev-down" class="size-5 text-n-700 shrink-0" />
                    </summary>
                    <div class="p-4 pt-3 space-y-4 border-t border-n-200">
                        <x-field label="Metode Pembelajaran" for="method" name="method" :optional="true" hint="Contoh: Praktik Bengkel / Diskusi Kelompok.">
                            <x-input id="method" name="method" value="{{ old('method') }}" placeholder="Contoh: Praktik / Diskusi" />
                        </x-field>

                        <x-field label="Media / Sumber Belajar" for="resources" name="resources" :optional="true" hint="Contoh: Jobsheet, Modul Ajar, LCD Proyektor.">
                            <x-input id="resources" name="resources" value="{{ old('resources') }}" placeholder="Contoh: Modul Ajar & Alat Praktik" />
                        </x-field>

                        <x-field label="Tujuan Pembelajaran" for="objective" name="objective" :optional="true">
                            <x-textarea id="objective" name="objective" rows="2" placeholder="Capaian pembelajaran yang diharapkan...">{{ old('objective') }}</x-textarea>
                        </x-field>

                        <x-field label="Catatan Tambahan" for="notes" name="notes" :optional="true">
                            <x-textarea id="notes" name="notes" rows="2" placeholder="Catatan kondisi alat, ruang, atau kendala teknis...">{{ old('notes') }}</x-textarea>
                        </x-field>
                    </div>
                </details>
            </div>
        </x-card>

        {{-- Bar Aksi Lengket di Bawah (Target sentuh >= 48px, jarak aman anti salah tekan) --}}
        <div class="sticky bottom-16 md:bottom-0 z-20 rounded-[var(--radius-card)] border border-n-200 bg-surface/95 backdrop-blur-sm px-4 py-3.5 shadow-[var(--shadow-elevated)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-sm text-n-600">
                <x-icon name="save" class="size-4.5 text-n-600 shrink-0" />
                <span data-autosave-status>Ketik untuk menyimpan cadangan draf lokal otomatis</span>
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-3">
                <x-button type="submit" variant="secondary" icon="save" onclick="document.getElementById('submit_action').value='draft'">
                    Simpan Draf
                </x-button>

                <x-button type="button" variant="primary" icon="doc-check"
                    onclick="document.getElementById('submit_action').value='sign'; openConfirmModal({
                        formId: 'create-journal-form',
                        title: 'Simpan & Sahkan Jurnal Baru',
                        summary: 'Pastikan rombel, mata pelajaran, materi, dan uraian kegiatan sudah sesuai.',
                        message: 'Jurnal baru akan langsung disahkan dan dikirim ke antrean validasi Waka Kurikulum / Kepala Sekolah.',
                        submitLabel: 'Ya, Sahkan Jurnal',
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
        const cocurWrap = document.getElementById('cocurricular-session-wrap');
        const topicActivityHint = document.getElementById('topic-activity-hint');
        const sessionRules = @json($sessionClientRules);

        let currentMode = @json($startManual) ? 'manual' : 'schedule';

        function applyModeButtons() {
            modeBtns.forEach((btn) => {
                const active = btn.getAttribute('data-entry-mode') === currentMode;
                btn.classList.toggle('bg-surface', active);
                btn.classList.toggle('text-brand-900', active);
                btn.classList.toggle('shadow-[var(--shadow-card)]', active);
                btn.classList.toggle('text-n-700', !active);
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
                manualWrap?.classList.add('opacity-75');
            } else {
                manualWrap?.classList.remove('opacity-75');
            }
        }

        function syncAbsenceVisibility() {
            if (!sessionSelect) return;
            const rule = sessionRules[sessionSelect.value] || {};
            if (absenceWrap) absenceWrap.classList.toggle('hidden', !rule.requires_reason);
            if (cocurWrap) cocurWrap.classList.toggle('hidden', !rule.requires_session_link);
            if (topicActivityHint) topicActivityHint.classList.toggle('hidden', !!rule.requires_topic_and_activity || !!rule.requires_reason);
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
