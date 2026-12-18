@extends('layouts.app')

@section('title', 'Detail Jurnal Pembelajaran')

@section('content')
@php
    $displayClass = $journal?->classGroup ?? $schedule?->classGroup;
    $displaySubject = $journal?->subject ?? $schedule?->subject;
    $pStart = $journal?->period_start ?? $schedule?->period_start;
    $pEnd = $journal?->period_end ?? $schedule?->period_end;
    $sAt = $journal?->starts_at ?? $schedule?->starts_at;
    $eAt = $journal?->ends_at ?? $schedule?->ends_at;
    $editable = $canEdit && (! $journal || $journal->isEditable());
    $actualTeacher = $journal?->teacher ?? auth()->user()->teacher;
    $isSelfTeacher = $actualTeacher && auth()->user()->teacher?->id === $actualTeacher->id;

    $currentSession = old('session_status', $journal?->session_status ?? ($schedule?->teacher_id ? 'held' : 'replaced'));
    $isAbsentInitial = \App\Support\SessionStatus::requiresReason($currentSession) || filled(old('absence_reason', $journal?->absence_reason));
    $isActivityInitial = \App\Support\SessionStatus::requiresSessionLink($currentSession) || filled(old('cocurricular_session_id', $journal?->cocurricular_session_id));
    $linkedCancelled = $journal?->cocurricularSession?->status === 'cancelled';
    $sessionClientRules = \App\Support\SessionStatus::clientRules();
    $hasOptionalValues = filled(old('method', $journal?->method))
        || filled(old('objective', $journal?->objective))
        || filled(old('resources', $journal?->resources))
        || filled(old('notes', $journal?->notes));

    $formAction = $journal
        ? route('journals.update', $journal)
        : route('journals.save', $schedule);
@endphp

<div class="max-w-3xl mx-auto {{ $editable ? 'pb-28 md:pb-12' : 'pb-12' }}">
    <x-page-header
        title="{{ $displayClass?->name }} — {{ $displaySubject?->name }}"
        subtitle="{{ $date->translatedFormat('l, d F Y') }} · Jam ke-{{ $pStart }}–{{ $pEnd }} ({{ substr((string) $sAt, 0, 5) }}–{{ substr((string) $eAt, 0, 5) }})"
        :backHref="route('journals.index', ['date' => $date->toDateString()])"
        backLabel="Kembali ke Daftar Jurnal">
        <x-slot:badge>
            <x-journal-status :status="$journal?->status" />
            @if (! $canEdit && $canValidate)
                <x-status-badge tone="neutral" icon="eye">Mode Pemantauan</x-status-badge>
            @endif
        </x-slot:badge>
    </x-page-header>

    {{-- Banner Sesi Kokurikuler Dibatalkan --}}
    @if ($linkedCancelled)
        <x-alert variant="warn" icon="warn" title="Perlu Ditinjau: Sesi Kokurikuler Dibatalkan" class="mb-5">
            Sesi kokurikuler <strong>{{ $journal->cocurricularSession?->title }}</strong> yang ditautkan ke jurnal ini telah dibatalkan
            @if ($journal->cocurricularSession?->cancel_reason)
                dengan alasan: "{{ $journal->cocurricularSession->cancel_reason }}"
            @endif
            . Silakan sesuaikan kembali status sesi jurnal ini.
        </x-alert>
    @endif

    {{-- Banner Dikembalikan untuk Revisi --}}
    @if ($journal && $journal->status === 'returned' && $journal->validation_note)
        <x-alert variant="warn" icon="uturn" title="Dikembalikan oleh {{ $journal->validator?->name ?? 'Waka Kurikulum / Kepala Sekolah' }}" class="mb-5">
            {{ $journal->validation_note }}
        </x-alert>
    @endif

    {{-- Banner Mode Terkunci (Disahkan / Divalidasi) --}}
    @if ($journal && ! $editable && ! ($journal->status === 'validated' && ! ($canRequestCorrection ?? false)))
        <x-alert variant="info" icon="lock" title="{{ $journal->status === 'validated' ? 'Jurnal Divalidasi & Terkunci' : 'Jurnal Telah Disahkan (Menunggu Validasi)' }}" class="mb-5">
            Isi jurnal bersifat hanya-baca dan telah tercatat dalam riwayat legalisir di bawah.
        </x-alert>
    @endif

    <div data-offline-banner class="hidden mb-5">
        <x-alert variant="warn" icon="cloud-off" title="Koneksi Internet Terputus">
            Perubahan teks tetap tersimpan di perangkat Anda sampai koneksi pulih.
        </x-alert>
    </div>

    {{-- Form Utama Jurnal (Satu kolom lega & ramah dibaca) --}}
    <form id="journal-detail-form" method="POST" action="{{ $formAction }}" data-journal-form="{{ $journal ? 'edit_' . $journal->id : 'schedule_' . $schedule?->id }}" class="space-y-6 mb-6">
        @csrf
        @if ($journal)
            @method('PUT')
        @else
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
        @endif

        <x-card title="Pelaksanaan & Materi Pembelajaran">
            <div class="space-y-5">
                {{-- Guru Pelaksana Aktual WAJIB read-only (Pasal II, tanpa input teacher_id) --}}
                <x-locked-teacher
                    :teacher="$actualTeacher"
                    :isSelf="$isSelfTeacher"
                    helper="Tercatat sesuai akun guru pelaksana aktual dan tidak dapat diubah." />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-field label="Status Sesi" for="session_status" name="session_status" :required="$editable">
                        <x-select id="session_status" name="session_status" :disabled="! $editable">
                            @foreach ($sessionStatuses as $key => $label)
                                <option value="{{ $key }}" @selected($currentSession === $key)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-field>

                    <x-field label="Ruang / Bengkel / Lab Aktual" for="room" name="room" :optional="true">
                        <x-input id="room" name="room" value="{{ old('room', $journal?->room ?? $schedule?->room) }}" :disabled="! $editable" placeholder="Contoh: Lab Komputer 1" />
                    </x-field>
                </div>

                <div id="absence-reason-wrap" class="{{ $isAbsentInitial ? '' : 'hidden' }} rounded-[12px] border border-warn-600/35 bg-warn-50 p-4">
                    <x-field label="Alasan Guru Berhalangan" for="absence_reason" name="absence_reason" :required="$editable">
                        <x-select id="absence_reason" name="absence_reason" :disabled="! $editable">
                            <option value="">-- Pilih Alasan Berhalangan --</option>
                            @foreach ($absenceReasons as $key => $label)
                                <option value="{{ $key }}" @selected(old('absence_reason', $journal?->absence_reason) === $key)>{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </x-field>
                </div>

                <div id="cocurricular-session-wrap" class="{{ $isActivityInitial ? '' : 'hidden' }} rounded-[12px] border border-brand-200 bg-brand-50/70 p-4 space-y-2">
                    <x-field label="Tautan Sesi Kokurikuler" for="cocurricular_session_id" name="cocurricular_session_id" :required="$editable" hint="Hanya memuat sesi kokurikuler yang diikuti rombel ini pada tanggal dan jam yang beririsan.">
                        <x-select id="cocurricular_session_id" name="cocurricular_session_id" :disabled="! $editable">
                            <option value="">-- Pilih Sesi Kokurikuler --</option>
                            @foreach (($cocurricularSessions ?? collect()) as $cs)
                                <option value="{{ $cs->id }}" @selected(old('cocurricular_session_id', $journal?->cocurricular_session_id) == $cs->id)>
                                    {{ $cs->date->format('d/m/Y') }} ({{ substr((string) $cs->starts_at, 0, 5) }}–{{ substr((string) $cs->ends_at, 0, 5) }}) · {{ $cs->title }}{{ $cs->status === 'cancelled' ? ' [DIBATALKAN]' : '' }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-field>
                </div>

                <x-field label="Materi / Topik Pembelajaran" for="topic" name="topic" :optional="$isActivityInitial" :required="$editable && ! $isActivityInitial">
                    <x-input id="topic" name="topic" value="{{ old('topic', $journal?->topic) }}" :disabled="! $editable" placeholder="Materi pokok yang diajarkan" />
                </x-field>

                <x-field label="Uraian Kegiatan Pembelajaran" for="activity" name="activity" :optional="$isActivityInitial" :required="$editable && ! $isActivityInitial">
                    <x-textarea id="activity" name="activity" rows="4" :disabled="! $editable" placeholder="Uraikan kegiatan pembelajaran yang berlangsung...">{{ old('activity', $journal?->activity) }}</x-textarea>
                </x-field>

                <details class="rounded-[12px] border border-n-200 bg-n-50/80" @if($hasOptionalValues || ! $editable) open @endif>
                    <summary class="min-h-12 px-4 py-3 flex items-center justify-between gap-2 text-[0.9375rem] font-semibold text-n-900 cursor-pointer hover:bg-n-100 rounded-[12px]">
                        <span>Detail Tambahan Pembelajaran (Metode, Tujuan, Media, Catatan)</span>
                        <x-icon name="chev-down" class="size-5 text-n-700 shrink-0" />
                    </summary>
                    <div class="p-4 pt-3 space-y-4 border-t border-n-200">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-field label="Metode Pembelajaran" for="method" name="method" :optional="true">
                                <x-input id="method" name="method" value="{{ old('method', $journal?->method) }}" :disabled="! $editable" placeholder="Contoh: Praktik Bengkel / Diskusi" />
                            </x-field>

                            <x-field label="Media / Sumber Belajar" for="resources" name="resources" :optional="true">
                                <x-input id="resources" name="resources" value="{{ old('resources', $journal?->resources) }}" :disabled="! $editable" />
                            </x-field>
                        </div>

                        <x-field label="Tujuan Pembelajaran" for="objective" name="objective" :optional="true">
                            <x-textarea id="objective" name="objective" rows="2" :disabled="! $editable">{{ old('objective', $journal?->objective) }}</x-textarea>
                        </x-field>

                        <x-field label="Catatan Tambahan" for="notes" name="notes" :optional="true">
                            <x-textarea id="notes" name="notes" rows="2" :disabled="! $editable">{{ old('notes', $journal?->notes) }}</x-textarea>
                        </x-field>
                    </div>
                </details>
            </div>
        </x-card>

        @if ($editable)
            <div class="sticky bottom-16 md:bottom-0 z-20 rounded-[var(--radius-card)] border border-n-200 bg-surface/95 backdrop-blur-sm px-4 py-3.5 shadow-[var(--shadow-elevated)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-sm text-n-600">
                    <x-icon name="save" class="size-4.5 text-n-600 shrink-0" />
                    <span data-autosave-status>{{ $journal ? 'Simpan perubahan draf terlebih dahulu sebelum mengesahkan' : 'Simpan draf untuk memunculkan tombol pengesahan' }}</span>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3">
                    <x-button type="submit" variant="secondary" icon="save">
                        Simpan Draf
                    </x-button>

                    @if ($journal)
                        <x-button type="button" variant="primary" icon="doc-check"
                            onclick="openConfirmModal({
                                formId: 'sign-journal-form',
                                title: '{{ $journal->status === 'returned' ? 'Konfirmasi Sahkan Ulang Jurnal' : 'Konfirmasi Pengesahan Jurnal' }}',
                                summary: '{{ $displayClass?->name }} — {{ $displaySubject?->name }} ({{ $date->translatedFormat('d M Y') }})',
                                message: 'Setelah disahkan, jurnal terkunci dan diteruskan ke antrean validasi Waka Kurikulum / Kepala Sekolah.',
                                submitLabel: '{{ $journal->status === 'returned' ? 'Ya, Sahkan Ulang' : 'Ya, Sahkan Jurnal' }}',
                                variant: 'brand',
                                legalMode: true,
                                showNote: true,
                                requireNote: {{ ($journal->teacher_id && auth()->user()->teacher?->id !== $journal->teacher_id) ? 'true' : 'false' }},
                                noteFieldName: 'note',
                                noteLabel: 'Catatan Pengesahan (Opsional)'
                            })">
                            {{ $journal->status === 'returned' ? 'Sahkan Ulang' : 'Sahkan Jurnal' }}
                        </x-button>
                    @endif
                </div>
            </div>
        @endif
    </form>

    @if ($journal && $editable)
        <form id="sign-journal-form" method="POST" action="{{ route('journals.sign', $journal) }}" class="hidden">
            @csrf
            <input type="hidden" name="note" value="">
            <input type="hidden" name="on_behalf" value="{{ ($journal->teacher_id && auth()->user()->teacher?->id !== $journal->teacher_id) ? '1' : '0' }}">
        </form>
    @endif

    {{-- Panel Validasi untuk Waka Kurikulum / Kepala Sekolah --}}
    @if ($canValidate && $journal && $journal->status === 'signed')
        <x-card class="mb-6 border-brand-200 bg-brand-50/40" title="Validasi Jurnal Pembelajaran" subtitle="Periksa kelengkapan materi dan kegiatan sebelum memvalidasi atau mengembalikan ke guru.">
            <div class="flex flex-wrap items-center justify-end gap-3">
                <x-button type="button" variant="danger-outline" icon="uturn"
                    onclick="openConfirmModal({
                        formId: 'detail-return-form',
                        title: 'Kembalikan Jurnal ke Guru',
                        summary: '{{ $displayClass?->name }} — {{ $displaySubject?->name }} ({{ $journal->teacher?->name }})',
                        message: 'Jurnal akan dikembalikan ke guru untuk dilengkapi. Catatan revisi wajib diisi.',
                        submitLabel: 'Kembalikan ke Guru',
                        variant: 'danger',
                        showNote: true,
                        requireNote: true,
                        noteFieldName: 'validation_note',
                        noteLabel: 'Catatan Revisi',
                        notePlaceholder: 'Tuliskan bagian yang perlu diperbaiki atau dilengkapi...'
                    })">
                    Kembalikan ke Guru…
                </x-button>

                <x-button type="button" variant="success" icon="check-double"
                    onclick="openConfirmModal({
                        formId: 'detail-validate-form',
                        title: 'Validasi & Kunci Jurnal',
                        summary: '{{ $displayClass?->name }} — {{ $displaySubject?->name }} ({{ $journal->teacher?->name }})',
                        message: 'Jurnal akan divalidasi sebagai arsip resmi dan dikunci permanen.',
                        submitLabel: 'Ya, Validasi Jurnal',
                        variant: 'ok',
                        showNote: true,
                        requireNote: false,
                        noteFieldName: 'validation_note',
                        noteLabel: 'Catatan Validasi (Opsional)'
                    })">
                    Validasi Jurnal…
                </x-button>
            </div>

            <form id="detail-validate-form" method="POST" action="{{ route('journals.validate', $journal) }}" class="hidden">
                @csrf
                <input type="hidden" name="decision" value="validate">
                <input type="hidden" name="validation_note" value="">
            </form>
            <form id="detail-return-form" method="POST" action="{{ route('journals.validate', $journal) }}" class="hidden">
                @csrf
                <input type="hidden" name="decision" value="return">
                <input type="hidden" name="validation_note" value="">
            </form>
        </x-card>
    @endif

    {{-- Banner Tervalidasi & Terkunci (non-pemilik koreksi) --}}
    @if ($journal && $journal->status === 'validated' && ! ($canRequestCorrection ?? false))
        <x-alert variant="ok" icon="check-double" title="Jurnal Tervalidasi & Terkunci" class="mb-6">
            Telah divalidasi oleh <strong>{{ $journal->validator?->name ?? 'Waka Kurikulum / Kepala Sekolah' }}</strong> pada {{ $journal->validated_at?->translatedFormat('d M Y H:i') }}.
            @if ($journal->validation_note)
                <div class="mt-1.5 font-semibold">Catatan: "{{ $journal->validation_note }}"</div>
            @endif
        </x-alert>
    @endif

    {{-- Panel Ajukan Koreksi (KHUSUS Guru Pemilik Jurnal Berstatus Disahkan / Divalidasi) --}}
    @if ($journal && ($canRequestCorrection ?? false))
        @php($pendingCorrection = $journal->correctionRequests->firstWhere('status', 'pending'))
        <x-card class="mb-6 border-warn-600/35" title="{{ $journal->status === 'validated' ? 'Jurnal Tervalidasi & Terkunci' : 'Jurnal Disahkan & Menunggu Validasi' }}">
            <div class="space-y-4">
                @if ($journal->status === 'validated')
                    <p class="text-sm text-n-700">
                        Divalidasi oleh <strong>{{ $journal->validator?->name }}</strong> pada {{ $journal->validated_at?->translatedFormat('d M Y H:i') }}.
                    </p>
                @endif

                @if ($pendingCorrection)
                    <x-alert variant="warn" icon="clock" title="Permintaan Koreksi Sedang Ditinjau Waka Kurikulum">
                        Alasan Anda: "{{ $pendingCorrection->reason }}"
                    </x-alert>
                @else
                    <p class="text-base text-n-700 leading-relaxed">
                        Apabila terdapat kekeliruan pengisian pada jurnal terkunci ini, ajukan permintaan pembukaan kembali kepada <strong>Waka Kurikulum</strong>.
                    </p>
                    <form method="POST" action="{{ route('corrections.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="document_type" value="teacher_journal">
                        <input type="hidden" name="document_id" value="{{ $journal->id }}">
                        <x-field label="Alasan Permintaan Koreksi" for="reason" name="reason" :required="true">
                            <x-input id="reason" name="reason" required placeholder="Jelaskan bagian yang keliru dan perlu diperbaiki..." />
                        </x-field>
                        <div class="flex justify-end">
                            <x-button type="submit" variant="warn" icon="uturn">
                                Ajukan Koreksi ke Kurikulum
                            </x-button>
                        </div>
                    </form>
                @endif
            </div>
        </x-card>
    @endif

    {{-- Riwayat Legalisir Append-Only --}}
    @if ($journal)
        <x-card title="Riwayat Legalisir (Audit Trail)" subtitle="Catatan bersifat permanen (hanya-baca) dengan sidik jari SHA-256.">
            <x-timeline :logs="$journal->signoffLogs" />
        </x-card>
    @endif
</div>

<script>
    (function () {
        const sessionSelect = document.getElementById('session_status');
        const absenceWrap = document.getElementById('absence-reason-wrap');
        const cocurWrap = document.getElementById('cocurricular-session-wrap');
        const sessionRules = @json($sessionClientRules);
        if (sessionSelect) {
            const sync = () => {
                const rule = sessionRules[sessionSelect.value] || {};
                if (absenceWrap) absenceWrap.classList.toggle('hidden', !rule.requires_reason);
                if (cocurWrap) cocurWrap.classList.toggle('hidden', !rule.requires_session_link);
            };
            sessionSelect.addEventListener('change', sync);
            sync();
        }
    })();
</script>
@endsection
