@extends('layouts.app')

@section('title', 'Detail Jurnal Kokurikuler')

@section('content')
@php
    $selectedCgIds = old('class_group_ids', $journal->classGroups->pluck('id')->all());
    $hasOptionalValues = filled(old('outcome', $journal->outcome))
        || filled(old('obstacles', $journal->obstacles))
        || filled(old('participant_count_actual', $journal->participant_count_actual))
        || filled(old('notes', $journal->notes));
@endphp

<div class="max-w-3xl mx-auto {{ $canEdit ? 'pb-28 md:pb-12' : 'pb-12' }}">
    <x-page-header
        title="{{ $journal->title }}"
        subtitle="{{ $journal->date->translatedFormat('l, d F Y') }} · {{ substr((string) $journal->starts_at, 0, 5) }}–{{ substr((string) $journal->ends_at, 0, 5) }} ({{ $journal->facilitatorRoleLabel() }})"
        :backHref="route('cocurricular.index')"
        backLabel="Kembali ke Daftar Kokurikuler">
        <x-slot:badge>
            <x-journal-status :status="$journal->status" />
            <x-status-badge :tone="$journal->facilitator_role === 'wali_kelas' ? 'info' : 'neutral'" icon="user">
                {{ $journal->facilitatorRoleLabel() }}
            </x-status-badge>
            @if (! $canEdit && $canValidate)
                <x-status-badge tone="neutral" icon="eye">Mode Pemantauan</x-status-badge>
            @endif
        </x-slot:badge>
    </x-page-header>

    @if ($journal->status === 'returned' && $journal->validation_note)
        <x-alert variant="warn" icon="uturn" title="Dikembalikan oleh {{ $journal->validator?->name ?? 'Waka Kurikulum / Kepala Sekolah' }}" class="mb-5">
            {{ $journal->validation_note }}
        </x-alert>
    @endif

    @if (! $canEdit && $journal->status === 'signed')
        <x-alert variant="info" icon="lock" title="Jurnal Telah Disahkan (Menunggu Validasi)" class="mb-5">
            Isi jurnal bersifat hanya-baca dan siap divalidasi oleh Waka Kurikulum atau Kepala Sekolah.
        </x-alert>
    @endif

    <form id="cocur-detail-form" method="POST" action="{{ route('cocurricular.journals.update', $journal) }}" class="space-y-6 mb-6">
        @csrf
        @method('PUT')

        <x-card title="Pelaksanaan & Identitas Kegiatan">
            <div class="space-y-5">
                <x-locked-teacher
                    :teacher="$journal->teacher"
                    :isSelf="$isOwner"
                    label="Guru Pelaksana"
                    helper="Tercatat sesuai akun guru pelaksana aktual dan tidak dapat diubah." />

                @if ($canEdit)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-field label="Peran dalam Kegiatan" for="facilitator_role" name="facilitator_role" :required="true">
                            <x-select id="facilitator_role" name="facilitator_role" required>
                                @foreach ($facilitatorRoles as $rKey => $rLabel)
                                    <option value="{{ $rKey }}" @selected(old('facilitator_role', $journal->facilitator_role) === $rKey)>{{ $rLabel }}</option>
                                @endforeach
                            </x-select>
                        </x-field>

                        <x-field label="Master Kegiatan (Opsional)" for="cocurricular_activity_id" name="cocurricular_activity_id" :optional="true">
                            <x-select id="cocurricular_activity_id" name="cocurricular_activity_id">
                                <option value="">-- Kegiatan Mandiri --</option>
                                @foreach ($masterActivities as $act)
                                    <option value="{{ $act->id }}" @selected(old('cocurricular_activity_id', $journal->cocurricular_activity_id) == $act->id)>{{ $act->name }}</option>
                                @endforeach
                            </x-select>
                        </x-field>
                    </div>

                    <x-field label="Judul Kegiatan" for="title" name="title" :required="true">
                        <x-input id="title" name="title" value="{{ old('title', $journal->title) }}" required />
                    </x-field>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-field label="Jenis Pelaksanaan" for="mode" name="mode" :required="true">
                            <x-select id="mode" name="mode" required>
                                @foreach ($modes as $mKey => $mLabel)
                                    <option value="{{ $mKey }}" @selected(old('mode', $journal->mode) === $mKey)>{{ $mLabel }}</option>
                                @endforeach
                            </x-select>
                        </x-field>
                        <x-field label="Lokasi Kegiatan" for="location" name="location" :optional="true">
                            <x-input id="location" name="location" value="{{ old('location', $journal->location) }}" />
                        </x-field>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <x-field label="Tanggal" for="date" name="date" :required="true">
                            <x-input id="date" type="date" name="date" value="{{ old('date', $journal->date->toDateString()) }}" required />
                        </x-field>
                        <x-field label="Waktu Mulai" for="starts_at" name="starts_at" :required="true">
                            <x-input id="starts_at" type="time" name="starts_at" value="{{ old('starts_at', substr((string) $journal->starts_at, 0, 5)) }}" required />
                        </x-field>
                        <x-field label="Waktu Selesai" for="ends_at" name="ends_at" :required="true">
                            <x-input id="ends_at" type="time" name="ends_at" value="{{ old('ends_at', substr((string) $journal->ends_at, 0, 5)) }}" required />
                        </x-field>
                    </div>

                    @include('cocurricular._class-group-picker', [
                        'classGroups' => $classGroups,
                        'selectedIds' => $selectedCgIds,
                        'homeroomIds' => $homeroomClassIds ?? [],
                        'label' => 'Rombel Peserta yang Didampingi',
                    ])
                @else
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm rounded-[12px] bg-n-50 border border-n-200 p-4">
                        <div>
                            <dt class="font-semibold text-n-600">Jenis &amp; Lokasi</dt>
                            <dd class="mt-1 text-n-900 font-semibold">{{ $modes[$journal->mode] ?? $journal->mode }} — {{ $journal->location ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-n-600">Rombel Peserta</dt>
                            <dd class="mt-1 text-n-900 font-medium">{{ implode(', ', $journal->class_group_names ?? []) ?: '—' }}</dd>
                        </div>
                    </dl>
                @endif

                <x-field label="Uraian Kegiatan Kokurikuler" for="activity" name="activity" :required="$canEdit">
                    <x-textarea id="activity" name="activity" rows="4" :disabled="! $canEdit">{{ old('activity', $journal->activity) }}</x-textarea>
                </x-field>

                <details class="rounded-[12px] border border-n-200 bg-n-50/80" @if($hasOptionalValues || ! $canEdit) open @endif>
                    <summary class="min-h-12 px-4 py-3 flex items-center justify-between gap-2 text-[0.9375rem] font-semibold text-n-900 cursor-pointer hover:bg-n-100 rounded-[12px]">
                        <span>Detail Tambahan (Hasil, Kendala, Jumlah Peserta, Catatan)</span>
                        <x-icon name="chev-down" class="size-5 text-n-700 shrink-0" />
                    </summary>
                    <div class="p-4 pt-3 space-y-4 border-t border-n-200">
                        <x-field label="Hasil / Capaian" for="outcome" name="outcome" :optional="true">
                            <x-textarea id="outcome" name="outcome" rows="2" :disabled="! $canEdit">{{ old('outcome', $journal->outcome) }}</x-textarea>
                        </x-field>
                        <x-field label="Kendala & Tindak Lanjut" for="obstacles" name="obstacles" :optional="true">
                            <x-textarea id="obstacles" name="obstacles" rows="2" :disabled="! $canEdit">{{ old('obstacles', $journal->obstacles) }}</x-textarea>
                        </x-field>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-field label="Jumlah Peserta Aktual" for="participant_count_actual" name="participant_count_actual" :optional="true">
                                <x-input id="participant_count_actual" type="number" min="0" name="participant_count_actual" value="{{ old('participant_count_actual', $journal->participant_count_actual) }}" :disabled="! $canEdit" />
                            </x-field>
                            <x-field label="Catatan Tambahan" for="notes" name="notes" :optional="true">
                                <x-input id="notes" name="notes" value="{{ old('notes', $journal->notes) }}" :disabled="! $canEdit" />
                            </x-field>
                        </div>
                    </div>
                </details>
            </div>
        </x-card>

        @if ($canEdit)
            <div class="sticky bottom-16 md:bottom-0 z-20 rounded-[var(--radius-card)] border border-n-200 bg-surface/95 backdrop-blur-sm px-4 py-3.5 shadow-[var(--shadow-elevated)] flex flex-wrap items-center justify-end gap-3">
                <x-button type="submit" variant="secondary" icon="save">
                    Simpan Draf
                </x-button>
                <x-button type="button" variant="primary" icon="doc-check"
                    onclick="openConfirmModal({
                        formId: 'sign-cocur-form',
                        title: '{{ $journal->status === 'returned' ? 'Konfirmasi Sahkan Ulang Jurnal Kokurikuler' : 'Konfirmasi Pengesahan Jurnal Kokurikuler' }}',
                        summary: '{{ $journal->title }} ({{ $journal->date->translatedFormat('d M Y') }})',
                        message: 'Setelah disahkan, jurnal terkunci dan diteruskan ke antrean validasi Waka Kurikulum / Kepala Sekolah.',
                        submitLabel: '{{ $journal->status === 'returned' ? 'Ya, Sahkan Ulang' : 'Ya, Sahkan Jurnal' }}',
                        variant: 'brand',
                        legalMode: true,
                        showNote: true,
                        requireNote: false,
                        noteFieldName: 'note',
                        noteLabel: 'Catatan Pengesahan (Opsional)'
                    })">
                    {{ $journal->status === 'returned' ? 'Sahkan Ulang' : 'Sahkan Jurnal' }}
                </x-button>
            </div>
        @endif
    </form>

    @if ($canEdit)
        <form id="sign-cocur-form" method="POST" action="{{ route('cocurricular.journal.sign', $journal) }}" class="hidden">
            @csrf
            <input type="hidden" name="note" value="">
        </form>
    @endif

    {{-- Lampiran Bukti Kegiatan (T501 - Disk Privat & Route Berotorisasi) --}}
    <x-card class="mb-6" title="Lampiran Bukti Kegiatan ({{ $journal->attachments->count() }}/5)" subtitle="Dokumentasi foto atau daftar hadir (JPG/PNG/PDF, maks. 5 MB per berkas). Disimpan di penyimpanan privat.">
        @if ($journal->attachments->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-5">
                @foreach ($journal->attachments as $att)
                    @php
                        $isImage = str_starts_with((string) $att->mime_type, 'image/');
                        $inlineUrl = route('cocurricular.attachments.download', ['attachment' => $att, 'inline' => 1]);
                    @endphp
                    <div class="rounded-[12px] border border-n-200 bg-n-50/70 overflow-hidden flex flex-col">
                        @if ($isImage)
                            <button type="button"
                                data-preview-src="{{ $inlineUrl }}"
                                data-preview-title="{{ $att->original_name }}"
                                class="group relative block w-full h-40 bg-n-100 overflow-hidden cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-700">
                                <img src="{{ $inlineUrl }}" alt="Pratinjau {{ $att->original_name }}" loading="lazy"
                                    class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-150">
                                <span class="absolute bottom-2 right-2 rounded bg-slate-900/85 px-2.5 py-1 text-xs font-semibold text-white shadow-sm">
                                    Perbesar
                                </span>
                            </button>
                        @else
                            <a href="{{ $inlineUrl }}" target="_blank" rel="noopener"
                                class="h-40 bg-n-100 flex flex-col items-center justify-center gap-2 text-n-700 hover:bg-n-200/60 transition-colors px-4 text-center">
                                <x-icon name="paperclip" class="size-7 text-brand-700" />
                                <span class="rounded bg-brand-50 border border-brand-200 px-2.5 py-0.5 text-xs font-bold text-brand-800">Dokumen PDF</span>
                                <span class="text-xs text-n-600">Klik untuk buka pratinjau</span>
                            </a>
                        @endif

                        <div class="p-3.5 flex-1 flex flex-col justify-between gap-3 border-t border-n-200 bg-surface">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-n-900 truncate" title="{{ $att->original_name }}">{{ $att->original_name }}</div>
                                <div class="text-xs text-n-600 num-tabular mt-0.5">{{ $att->humanSize() }} &bull; {{ $att->created_at?->translatedFormat('d M Y H:i') }}</div>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-n-200">
                                <x-button size="sm" variant="secondary" icon="download" :href="route('cocurricular.attachments.download', $att)">
                                    Unduh
                                </x-button>
                                @if ($canEdit)
                                    <form method="POST" action="{{ route('cocurricular.attachments.destroy', $att) }}" onsubmit="return confirm('Hapus lampiran ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="min-h-10 px-3 py-1.5 rounded-lg text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-n-600 mb-3">Belum ada lampiran dokumentasi yang diunggah.</p>
        @endif

        @if ($canEdit && $journal->attachments->count() < \App\Models\CocurricularAttachment::MAX_FILES_PER_JOURNAL)
            <form method="POST" action="{{ route('cocurricular.attachments.store', $journal) }}" enctype="multipart/form-data" class="space-y-4 pt-3 border-t border-n-200">
                @csrf
                <div class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
                    <div class="flex-1">
                        <x-field label="Unggah Tambahan Lampiran" for="cocur-att-upload" name="attachments" hint="Pilih 1 atau lebih berkas JPG/PNG/PDF (sisa kuota: {{ \App\Models\CocurricularAttachment::MAX_FILES_PER_JOURNAL - $journal->attachments->count() }} berkas). Pratinjau gambar langsung tampil sebelum diunggah & disahkan.">
                            <input id="cocur-att-upload" type="file" name="attachments[]" multiple required accept=".jpg,.jpeg,.png,.pdf"
                                class="w-full rounded-[10px] border-[1.5px] border-dashed border-n-400 bg-n-50 p-2.5 text-sm text-n-800 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-700 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-surface cursor-pointer">
                        </x-field>
                    </div>
                    <x-button type="submit" variant="secondary" icon="upload">Unggah Lampiran</x-button>
                </div>

                <div id="cocur-edit-preview-wrap" class="hidden space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-n-900">Pratinjau Gambar Akan Diunggah</span>
                        <button type="button" id="cocur-edit-clear-att" class="text-xs font-semibold text-danger-700 hover:underline cursor-pointer">
                            Bersihkan Pilihan
                        </button>
                    </div>
                    <div id="cocur-edit-preview-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-3"></div>
                </div>
            </form>
        @endif
    </x-card>

    @include('cocurricular.partials.attachment-preview')
    <script>
        window.bindCocurAttachmentPreview('cocur-att-upload', 'cocur-edit-preview-grid', 'cocur-edit-preview-wrap', 'cocur-edit-clear-att');
    </script>

    @if ($canValidate && $journal->status === 'signed')
        <x-card class="mb-6 border-brand-200 bg-brand-50/40" title="Validasi Jurnal Kokurikuler" subtitle="Periksa kelengkapan kegiatan sebelum memvalidasi atau mengembalikan ke guru.">
            <div class="flex flex-wrap items-center justify-end gap-3">
                <x-button type="button" variant="danger-outline" icon="uturn"
                    onclick="openConfirmModal({
                        formId: 'cocur-return-form',
                        title: 'Kembalikan Jurnal Kokurikuler',
                        summary: '{{ $journal->title }} ({{ $journal->teacher?->name }})',
                        message: 'Jurnal akan dikembalikan ke guru untuk dilengkapi. Catatan revisi wajib diisi.',
                        submitLabel: 'Kembalikan ke Guru',
                        variant: 'danger',
                        showNote: true,
                        requireNote: true,
                        noteFieldName: 'validation_note',
                        noteLabel: 'Catatan Revisi'
                    })">
                    Kembalikan ke Guru…
                </x-button>
                <x-button type="button" variant="success" icon="check-double"
                    onclick="openConfirmModal({
                        formId: 'cocur-validate-form',
                        title: 'Validasi & Kunci Jurnal Kokurikuler',
                        summary: '{{ $journal->title }} ({{ $journal->teacher?->name }})',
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
            <form id="cocur-validate-form" method="POST" action="{{ route('cocurricular.journal.validate', $journal) }}" class="hidden">
                @csrf
                <input type="hidden" name="decision" value="validate">
                <input type="hidden" name="validation_note" value="">
            </form>
            <form id="cocur-return-form" method="POST" action="{{ route('cocurricular.journal.validate', $journal) }}" class="hidden">
                @csrf
                <input type="hidden" name="decision" value="return">
                <input type="hidden" name="validation_note" value="">
            </form>
        </x-card>
    @endif

    @if ($journal->status === 'validated' && ! $canRequestCorrection)
        <x-alert variant="ok" icon="check-double" title="Jurnal Tervalidasi & Terkunci" class="mb-6">
            Telah divalidasi oleh <strong>{{ $journal->validator?->name ?? 'Waka Kurikulum / Kepala Sekolah' }}</strong> pada {{ $journal->validated_at?->translatedFormat('d M Y H:i') }}.
            @if ($journal->validation_note)
                <div class="mt-1.5 font-semibold">Catatan: "{{ $journal->validation_note }}"</div>
            @endif
        </x-alert>
    @endif

    @if ($canRequestCorrection)
        @php($pendingCorrection = $journal->correctionRequests->firstWhere('status', 'pending'))
        <x-card class="mb-6 border-warn-600/35" title="Ajukan Koreksi ke Waka Kurikulum">
            @if ($pendingCorrection)
                <x-alert variant="warn" icon="clock" title="Permintaan Koreksi Sedang Ditinjau Waka Kurikulum">
                    Alasan Anda: "{{ $pendingCorrection->reason }}"
                </x-alert>
            @else
                <form method="POST" action="{{ route('corrections.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="document_type" value="cocurricular_journal">
                    <input type="hidden" name="document_id" value="{{ $journal->id }}">
                    <x-field label="Alasan Permintaan Koreksi" for="cocur-corr-reason" name="reason" :required="true">
                        <x-input id="cocur-corr-reason" name="reason" required placeholder="Jelaskan bagian yang keliru dan perlu diperbaiki..." />
                    </x-field>
                    <div class="flex justify-end">
                        <x-button type="submit" variant="warn" icon="uturn">Ajukan Koreksi ke Kurikulum</x-button>
                    </div>
                </form>
            @endif
        </x-card>
    @endif

    <x-card title="Riwayat Legalisir (Audit Trail)" subtitle="Catatan bersifat permanen (hanya-baca) dengan sidik jari SHA-256.">
        <x-timeline :logs="$journal->signoffLogs" />
    </x-card>
</div>
@endsection
