@extends('layouts.app')

@section('title', 'Buat Jurnal Pembelajaran Baru')

@section('content')
<div class="mb-6">
    <a href="{{ route('journals.index', ['date' => $date->toDateString()]) }}" class="text-xs font-semibold text-indigo-600 hover:underline">&larr; Kembali ke daftar jurnal</a>
    <h1 class="text-2xl font-bold text-slate-900 mt-1">Buat Jurnal Pembelajaran Baru</h1>
    <p class="text-sm text-slate-500">Pilih jadwal blok yang tersedia atau buat jurnal pembelajaran secara mandiri untuk kelas dan mapel yang diajar.</p>
</div>

<form id="create-journal-form" method="POST" action="{{ route('journals.store') }}" class="bg-white border border-slate-200 rounded-xl shadow-xs p-6 space-y-5">
    @csrf
    <input type="hidden" id="submit_action" name="submit_action" value="draft">

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Sumber Jadwal (Opsional)</label>
            <select id="schedule_id" name="schedule_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
                        {{ $sch->dayName() }} | {{ $sch->periodLabel() }} | {{ $sch->classGroup->name }} — {{ $sch->subject->name }}
                        {{ $sch->teacher_id ? '' : '(Tanpa Guru)' }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-400">Jika memilih jadwal blok, rombel, mapel, dan jam pelajaran mengikuti jadwal tersebut.</p>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mengajar <span class="text-rose-500">*</span></label>
            <input type="date" name="date" value="{{ old('date', $date->toDateString()) }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>

    <div id="manual-block-fields" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Rombel <span class="text-rose-500">*</span></label>
            <select id="class_group_id" name="class_group_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">-- Pilih Rombel --</option>
                @foreach ($classGroups as $cg)
                    <option value="{{ $cg->id }}" @selected(old('class_group_id') == $cg->id)>{{ $cg->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran <span class="text-rose-500">*</span></label>
            <select id="subject_id" name="subject_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">-- Pilih Mapel --</option>
                @foreach ($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected(old('subject_id') == $sub->id)>
                        {{ $sub->name }} (Kls {{ $sub->grade }} / {{ $sub->program?->code ?? 'Umum' }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Jam ke- (Mulai–Selesai)</label>
            <div class="flex gap-1.5">
                <input type="number" id="period_start" name="period_start" min="1" max="15" value="{{ old('period_start', 1) }}" class="w-1/2 rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
                <input type="number" id="period_end" name="period_end" min="1" max="15" value="{{ old('period_end', 2) }}" class="w-1/2 rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu (Mulai–Selesai)</label>
            <div class="flex gap-1.5">
                <input type="time" id="starts_at" name="starts_at" value="{{ old('starts_at', '07:00') }}" class="w-1/2 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">
                <input type="time" id="ends_at" name="ends_at" value="{{ old('ends_at', '08:30') }}" class="w-1/2 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Status Sesi</label>
            <select name="session_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($sessionStatuses as $key => $label)
                    <option value="{{ $key }}" @selected(old('session_status', 'held') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pelaksana</label>
            <select name="teacher_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($teachers as $t)
                    <option value="{{ $t->id }}" @selected(old('teacher_id', auth()->user()->teacher?->id) == $t->id)>{{ $t->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Ruang Aktual (teks)</label>
            <input type="text" id="room" name="room" value="{{ old('room') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Contoh: Bengkel TM 1">
        </div>
    </div>

    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Berhalangan (jika Guru Berhalangan)</label>
        <select name="absence_reason" class="w-full md:w-1/3 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">-- Pilih Alasan --</option>
            @foreach ($absenceReasons as $key => $label)
                <option value="{{ $key }}" @selected(old('absence_reason') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Materi / Topik Pembelajaran <span class="text-rose-500">*</span></label>
            <input type="text" name="topic" value="{{ old('topic') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Materi pokok yang diajarkan">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pembelajaran (opsional)</label>
            <input type="text" name="method" value="{{ old('method') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Contoh: Praktik / Diskusi">
        </div>
    </div>

    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Uraian Kegiatan <span class="text-rose-500">*</span></label>
        <textarea name="activity" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Uraikan kegiatan pembelajaran...">{{ old('activity') }}</textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Tujuan Pembelajaran (opsional)</label>
            <textarea name="objective" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('objective') }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Media / Sumber Belajar (opsional)</label>
            <input type="text" name="resources" value="{{ old('resources') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>

    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan (opsional)</label>
        <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
    </div>

    <div class="pt-4 border-t border-slate-200 flex flex-wrap justify-end gap-2">
        <button type="submit" onclick="document.getElementById('submit_action').value='draft'"
            class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm font-semibold hover:bg-slate-100 cursor-pointer">
            Simpan sebagai Draf
        </button>
        <button type="button"
            onclick="document.getElementById('submit_action').value='sign'; openConfirmModal({
                formId: 'create-journal-form',
                title: 'Simpan & Sahkan Jurnal Baru',
                message: 'Jurnal baru akan langsung disahkan dan dikirim ke antrean validasi Admin/Waka.',
                submitLabel: 'Simpan & Sah',
                showNote: false
            })"
            class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
            Simpan &amp; Sah
        </button>
    </div>
</form>

<script>
    const scheduleSelect = document.getElementById('schedule_id');
    const manualWrap = document.getElementById('manual-block-fields');

    function syncScheduleSelection() {
        const opt = scheduleSelect.options[scheduleSelect.selectedIndex];
        if (scheduleSelect.value !== '') {
            document.getElementById('class_group_id').value = opt.dataset.class || '';
            document.getElementById('subject_id').value = opt.dataset.subject || '';
            document.getElementById('period_start').value = opt.dataset.pstart || '1';
            document.getElementById('period_end').value = opt.dataset.pend || '2';
            document.getElementById('starts_at').value = opt.dataset.sstart || '07:00';
            document.getElementById('ends_at').value = opt.dataset.send || '08:30';
            if (opt.dataset.room) {
                document.getElementById('room').value = opt.dataset.room;
            }
            manualWrap.classList.add('opacity-60');
        } else {
            manualWrap.classList.remove('opacity-60');
        }
    }

    scheduleSelect.addEventListener('change', syncScheduleSelection);
    syncScheduleSelection();
</script>
@endsection
