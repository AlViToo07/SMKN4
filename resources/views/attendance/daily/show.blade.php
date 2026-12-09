@extends('layouts.app')

@section('title', 'Absensi ' . $classGroup->name)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <a href="{{ route('attendance.daily.index', ['date' => $date->toDateString()]) }}" class="text-xs font-semibold text-indigo-600 hover:underline">&larr; Kembali ke daftar absensi</a>
        <h1 class="text-2xl font-bold text-slate-900 mt-1">Absensi Harian: {{ $classGroup->name }}</h1>
        <p class="text-sm text-slate-500">
            Tanggal {{ $date->format('d M Y') }} &bull; Program {{ $classGroup->program->name }} &bull; Wali Kelas: {{ $classGroup->homeroomTeacher?->name ?? '—' }}
        </p>
    </div>

    @if ($attendance)
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold
            {{ $attendance->status === 'final' ? 'bg-emerald-100 text-emerald-800' : ($attendance->status === 'signed' ? 'bg-indigo-100 text-indigo-800' : ($attendance->status === 'reopened' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700')) }}">
            STATUS: {{ strtoupper($attendance->status) }}
        </span>
    @endif
</div>

@if (! $resolution['is_effective_day'])
    <div class="rounded-xl bg-amber-50 border border-amber-200 p-6 text-amber-900">
        Tanggal {{ $date->format('d M Y') }} bukan hari efektif sekolah
        ({{ $resolution['holiday'] ? $resolution['holiday']->type . ': ' . $resolution['holiday']->note : 'Akhir pekan' }}).
    </div>
@elseif ($attendance)
    <div class="bg-white border border-slate-200 rounded-xl p-5 mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="text-xs font-semibold uppercase text-slate-500">Penanggung Jawab Absensi (Jam ke-1)</div>
            <div class="text-base font-bold text-slate-900">{{ $attendance->responsibleTeacher?->name ?? 'Belum ditentukan' }}</div>
            <div class="text-xs text-slate-500">Sumber penentuan otomatis: {{ $resolution['source'] }}</div>
        </div>

        @hasanyrole('admin|waka_kepsek')
            <form method="POST" action="{{ route('attendance.daily.override-responsible', $attendance) }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <select name="responsible_teacher_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">-- Pilih Guru --</option>
                    @foreach ($teachers as $t)
                        <option value="{{ $t->id }}" @selected($attendance->responsible_teacher_id === $t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="reason" required placeholder="Alasan ubah PJ" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold cursor-pointer">Ubah PJ</button>
            </form>
        @endhasanyrole
    </div>

    <form method="POST" action="{{ route('attendance.daily.save', $attendance) }}" class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden mb-6">
        @csrf
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left w-12">No</th>
                        <th class="px-4 py-3 text-left">NIS</th>
                        <th class="px-4 py-3 text-left">Nama Siswa</th>
                        <th class="px-4 py-3 text-left">Status (H / I / S / A / D)</th>
                        <th class="px-4 py-3 text-left">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($attendance->records as $idx => $record)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-500">{{ $idx + 1 }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ $record->student->student_no }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ $record->student->name }}</td>
                            <td class="px-4 py-2.5">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($statuses as $code => $label)
                                        <label class="inline-flex items-center gap-1 px-2.5 py-1 rounded border text-xs font-semibold cursor-pointer
                                            {{ $record->status === $code ? 'bg-indigo-50 border-indigo-400 text-indigo-800' : 'border-slate-200 text-slate-600' }}">
                                            <input type="radio" name="records[{{ $record->student_id }}][status]" value="{{ $code }}"
                                                @checked($record->status === $code) @disabled(! $attendance->isEditable())>
                                            <span>{{ $code }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="text" name="records[{{ $record->student_id }}][note]" value="{{ $record->note }}"
                                    @disabled(! $attendance->isEditable())
                                    class="w-full rounded border border-slate-300 px-2.5 py-1 text-xs" placeholder="Catatan opsional">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-5 border-t border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="flex-1">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Harian Rombel</label>
                <input type="text" name="note" value="{{ $attendance->note }}" @disabled(! $attendance->isEditable())
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" placeholder="Catatan umum absensi hari ini...">
            </div>

            @if ($attendance->isEditable())
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm font-semibold hover:bg-slate-100 cursor-pointer">
                        Simpan Perubahan
                    </button>
                    <button type="button"
                        onclick="openConfirmModal({
                            formId: 'sign-attendance-form',
                            title: 'Konfirmasi Pengesahan Absensi Harian',
                            message: 'Anda akan mengesahkan absensi {{ $classGroup->name }} tanggal {{ $date->format('d M Y') }}. Tindakan ini tercatat di signoff_logs.',
                            submitLabel: 'Sah',
                            showNote: true,
                            requireNote: {{ ($attendance->responsible_teacher_id && auth()->user()->teacher?->id !== $attendance->responsible_teacher_id) ? 'true' : 'false' }},
                            noteFieldName: 'note'
                        })"
                        class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                        Sah
                    </button>
                </div>
            @endif
        </div>
    </form>

    @if ($attendance->isEditable())
        <form id="sign-attendance-form" method="POST" action="{{ route('attendance.daily.sign', $attendance) }}" class="hidden">
            @csrf
            <input type="hidden" name="note" value="">
            <input type="hidden" name="on_behalf" value="{{ ($attendance->responsible_teacher_id && auth()->user()->teacher?->id !== $attendance->responsible_teacher_id) ? '1' : '0' }}">
        </form>
    @else
        {{-- Dokumen final: tampilkan form ajukan koreksi --}}
        <div class="bg-white border border-amber-200 rounded-xl p-5 mb-6">
            <h3 class="font-semibold text-slate-900">Dokumen Terkunci (Final)</h3>
            <p class="text-xs text-slate-600 mt-1">Rekap mingguan telah disahkan wali kelas. Ajukan permintaan koreksi ke Waka/Kepsek bila perlu membuka kembali absensi ini.</p>
            <form method="POST" action="{{ route('corrections.store') }}" class="mt-3 flex flex-col sm:flex-row gap-2">
                @csrf
                <input type="hidden" name="document_type" value="daily_attendance">
                <input type="hidden" name="document_id" value="{{ $attendance->id }}">
                <input type="text" name="reason" required placeholder="Jelaskan alasan koreksi..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="px-4 py-2 rounded-lg bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 cursor-pointer">
                    Ajukan Koreksi
                </button>
            </form>
        </div>
    @endif

    {{-- Riwayat Log Pengesahan --}}
    <div class="bg-white border border-slate-200 rounded-xl p-5">
        <h3 class="font-semibold text-slate-900 mb-3">Riwayat Legalisir (Signoff Logs)</h3>
        <div class="space-y-2 text-xs">
            @forelse ($attendance->signoffLogs as $log)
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
                <div class="text-slate-400">Belum ada log pengesahan untuk dokumen ini.</div>
            @endforelse
        </div>
    </div>
@endif
@endsection
