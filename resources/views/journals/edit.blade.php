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
@endphp

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <a href="{{ route('journals.index', ['date' => $date->toDateString()]) }}" class="text-xs font-semibold text-indigo-600 hover:underline">&larr; Kembali ke daftar jurnal</a>
        <h1 class="text-2xl font-bold text-slate-900 mt-1">
            Jurnal: {{ $displayClass?->name }} — {{ $displaySubject?->name }}
        </h1>
        <p class="text-sm text-slate-500">
            {{ $date->format('d M Y') }} &bull; Jam ke-{{ $pStart }}–{{ $pEnd }}
            ({{ substr((string) $sAt, 0, 5) }}–{{ substr((string) $eAt, 0, 5) }})
            &bull; Pelaksana: {{ ($journal?->teacher ?? $schedule?->teacher)?->name ?? 'Belum Ada Guru' }}
        </p>
    </div>

    <div class="flex items-center gap-2">
        @if (! $canEdit && $canValidate)
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">Mode Pemantauan</span>
        @endif
        @if ($journal)
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold
                {{ $journal->status === 'validated' ? 'bg-emerald-100 text-emerald-800' : ($journal->status === 'signed' ? 'bg-indigo-100 text-indigo-800' : ($journal->status === 'returned' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700')) }}">
                STATUS: {{ strtoupper($journal->status) }}
            </span>
        @endif
    </div>
</div>

@if ($journal && $journal->status === 'returned' && $journal->validation_note)
    <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-900">
        <div class="font-semibold">Jurnal Dikembalikan oleh {{ $journal->validator?->name ?? 'Admin/Waka' }}:</div>
        <div class="mt-1">{{ $journal->validation_note }}</div>
    </div>
@endif

@php
    $formAction = $journal
        ? route('journals.update', $journal)
        : route('journals.save', $schedule);
@endphp

<form method="POST" action="{{ $formAction }}" class="bg-white border border-slate-200 rounded-xl shadow-xs p-6 space-y-5 mb-6">
    @csrf
    @if ($journal)
        @method('PUT')
    @else
        <input type="hidden" name="date" value="{{ $date->toDateString() }}">
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Status Sesi</label>
            <select id="session_status" name="session_status" @disabled(! $editable) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                @foreach ($sessionStatuses as $key => $label)
                    <option value="{{ $key }}" @selected(old('session_status', $journal?->session_status ?? ($schedule?->teacher_id ? 'held' : 'replaced')) === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pelaksana Aktual</label>
            <select name="teacher_id" @disabled(! $editable) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                <option value="">-- Kosong (jika berhalangan tanpa pengganti) --</option>
                @foreach ($teachers as $t)
                    <option value="{{ $t->id }}" @selected(old('teacher_id', $journal?->teacher_id ?? $schedule?->teacher_id) == $t->id)>
                        {{ $t->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Ruang Aktual (teks)</label>
            <input type="text" name="room" value="{{ old('room', $journal?->room ?? $schedule?->room) }}" @disabled(! $editable)
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50" placeholder="Contoh: Lab RPL 1">
        </div>
    </div>

    <div id="absence-reason-wrap">
        <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Berhalangan (jika Guru Berhalangan)</label>
        <select name="absence_reason" @disabled(! $editable) class="w-full md:w-1/3 rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
            <option value="">-- Pilih Alasan --</option>
            @foreach ($absenceReasons as $key => $label)
                <option value="{{ $key }}" @selected(old('absence_reason', $journal?->absence_reason) === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Materi / Topik Pembelajaran <span class="text-rose-500">*</span></label>
            <input type="text" name="topic" value="{{ old('topic', $journal?->topic) }}" @disabled(! $editable)
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50" placeholder="Materi pokok yang diajarkan">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pembelajaran (opsional)</label>
            <input type="text" name="method" value="{{ old('method', $journal?->method) }}" @disabled(! $editable)
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50" placeholder="Contoh: Praktik Bengkel / Diskusi">
        </div>
    </div>

    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Uraian Kegiatan <span class="text-rose-500">*</span></label>
        <textarea name="activity" rows="4" @disabled(! $editable) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50"
            placeholder="Uraikan kegiatan pembelajaran yang berlangsung...">{{ old('activity', $journal?->activity) }}</textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Tujuan Pembelajaran (opsional)</label>
            <textarea name="objective" rows="2" @disabled(! $editable) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">{{ old('objective', $journal?->objective) }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Media / Sumber Belajar (opsional)</label>
            <input type="text" name="resources" value="{{ old('resources', $journal?->resources) }}" @disabled(! $editable)
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
        </div>
    </div>

    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan (opsional)</label>
        <textarea name="notes" rows="2" @disabled(! $editable) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">{{ old('notes', $journal?->notes) }}</textarea>
    </div>

    @if ($editable)
        <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-end gap-2">
            <button type="submit" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm font-semibold hover:bg-slate-100 cursor-pointer">
                Simpan Draf
            </button>
            @if ($journal)
                <button type="button"
                    onclick="openConfirmModal({
                        formId: 'sign-journal-form',
                        title: 'Konfirmasi Pengesahan Jurnal',
                        message: 'Anda akan mengesahkan jurnal {{ $displayClass?->name }} ({{ $displaySubject?->name }}). Setelah disahkan, jurnal menunggu validasi.',
                        submitLabel: 'Sah',
                        showNote: true,
                        requireNote: {{ ($journal->teacher_id && auth()->user()->teacher?->id !== $journal->teacher_id) ? 'true' : 'false' }},
                        noteFieldName: 'note'
                    })"
                    class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                    Sah
                </button>
            @endif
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

{{-- Panel Validasi untuk Admin / Waka ketika jurnal sudah disahkan guru --}}
@if ($canValidate && $journal && $journal->status === 'signed')
    <div class="bg-white border border-indigo-200 rounded-xl p-5 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="font-semibold text-slate-900">Validasi Jurnal Pembelajaran</h3>
            <p class="text-xs text-slate-600 mt-0.5">Jurnal telah disahkan oleh guru. Anda dapat memvalidasi untuk mengunci atau mengembalikan untuk revisi.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button"
                onclick="openConfirmModal({
                    formId: 'detail-validate-form',
                    title: 'Validasi Jurnal',
                    message: 'Validasi jurnal {{ $displayClass?->name }} ({{ $displaySubject?->name }})? Dokumen akan terkunci.',
                    submitLabel: 'Validasi',
                    showNote: true,
                    requireNote: false,
                    noteFieldName: 'validation_note'
                })"
                class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 cursor-pointer">
                Validasi
            </button>
            <button type="button"
                onclick="openConfirmModal({
                    formId: 'detail-return-form',
                    title: 'Kembalikan Jurnal ke Guru',
                    message: 'Masukkan catatan revisi untuk dikembalikan ke guru.',
                    submitLabel: 'Kembalikan',
                    showNote: true,
                    requireNote: true,
                    noteFieldName: 'validation_note'
                })"
                class="px-4 py-2 rounded-lg bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 cursor-pointer">
                Kembalikan
            </button>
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
    </div>
@endif

@if ($journal && $journal->status === 'validated')
    <div class="bg-white border border-amber-200 rounded-xl p-5 mb-6">
        <h3 class="font-semibold text-slate-900">Jurnal Tervalidasi &amp; Terkunci</h3>
        <p class="text-xs text-slate-600 mt-1">Divalidasi oleh {{ $journal->validator?->name }} pada {{ $journal->validated_at?->format('d M Y H:i') }}. Ajukan koreksi jika perlu mengubah isi.</p>
        <form method="POST" action="{{ route('corrections.store') }}" class="mt-3 flex flex-col sm:flex-row gap-2">
            @csrf
            <input type="hidden" name="document_type" value="teacher_journal">
            <input type="hidden" name="document_id" value="{{ $journal->id }}">
            <input type="text" name="reason" required placeholder="Alasan permintaan koreksi..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="px-4 py-2 rounded-lg bg-amber-600 text-white text-sm font-semibold cursor-pointer">Ajukan Koreksi</button>
        </form>
    </div>
@endif

@if ($journal)
    <div class="bg-white border border-slate-200 rounded-xl p-5">
        <h3 class="font-semibold text-slate-900 mb-3">Riwayat Legalisir (Signoff Logs)</h3>
        <div class="space-y-2 text-xs">
            @forelse ($journal->signoffLogs as $log)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-slate-100 pb-2">
                    <div>
                        <span class="font-semibold text-slate-800">{{ $log->name_snapshot }}</span>
                        <span class="text-slate-500">({{ $log->role }})</span>
                        &mdash; <span class="font-semibold text-indigo-700">{{ $log->action }}</span>
                        @if ($log->note)
                            <span class="text-slate-600">: "{{ $log->note }}"</span>
                        @endif
                    </div>
                    <div class="text-slate-400 font-mono">
                        {{ $log->created_at->format('d M Y H:i') }} &bull; {{ substr($log->content_hash, 0, 12) }}...
                    </div>
                </div>
            @empty
                <div class="text-slate-400">Belum ada log pengesahan untuk jurnal ini.</div>
            @endforelse
        </div>
    </div>
@endif
@endsection
