@extends('layouts.app')

@section('title', 'Jadwal Blok Pembelajaran')

@section('content')
@include('admin.partials.nav')

<x-page-header
    title="Jadwal Blok & Perwalian"
    breadcrumb="Jadwal Blok"
    subtitle="Sistem memblokir jadwal bentrok rombel atau guru pada pekan berlaku yang beririsan, sedangkan kesamaan ruang memunculkan peringatan non-blokir." />

@if (($needsReviewCount ?? 0) > 0)
    <x-alert variant="warn" icon="warn" title="{{ $needsReviewCount }} Jadwal Perwalian Pengganti Perlu Ditinjau" class="mb-5">
        Terdapat jadwal perwalian pengganti yang pelajaran acuannya sudah dinonaktifkan atau dihapus. Periksa daftar di bawah dan perbarui bila perlu.
    </x-alert>
@endif

{{-- Pembeda Visual Bentrok: Blokir (Merah) vs Peringatan Ruang (Kuning) --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
    <div class="rounded-[12px] border border-danger-600/25 bg-danger-50 px-4 py-3.5 text-sm text-danger-800 flex items-start gap-2.5 leading-relaxed">
        <x-icon name="x-circle" class="size-5 shrink-0 mt-0.5 text-danger-700" />
        <div><strong>Bentrok Diblokir (Merah):</strong> Satu rombel atau guru tidak boleh bentrok pada hari &amp; pekan yang sama (kecuali pasangan perwalian pengganti dengan pelajaran yang digantikannya).</div>
    </div>
    <div class="rounded-[12px] border border-warn-600/30 bg-warn-50 px-4 py-3.5 text-sm text-warn-800 flex items-start gap-2.5 leading-relaxed">
        <x-icon name="warn" class="size-5 shrink-0 mt-0.5 text-warn-700" />
        <div><strong>Peringatan Ruang (Kuning Non-Blokir):</strong> Penggunaan ruang/bengkel yang sama pada jam beririsan tetap diizinkan dan disimpan dengan catatan peringatan.</div>
    </div>
</div>

<x-filter-bar>
    <form method="GET" action="{{ route('admin.schedules.index') }}" class="flex flex-wrap items-center gap-3">
        <div class="min-w-[200px]">
            <label for="filter-semester" class="sr-only">Filter semester</label>
            <x-select id="filter-semester" name="semester_id">
                @foreach ($semesters as $sem)
                    <option value="{{ $sem->id }}" @selected($selectedSemesterId === $sem->id)>{{ $sem->academicYear->name }} - {{ $sem->name }}</option>
                @endforeach
            </x-select>
        </div>

        <div class="min-w-[180px]">
            <label for="filter-class-group" class="sr-only">Filter rombel</label>
            <x-select id="filter-class-group" name="class_group_id">
                <option value="">Semua Rombel</option>
                @foreach ($classGroups as $cg)
                    <option value="{{ $cg->id }}" @selected((string) $selectedClassGroupId === (string) $cg->id)>{{ $cg->name }}</option>
                @endforeach
            </x-select>
        </div>

        <div class="min-w-[160px]">
            <label for="filter-kind" class="sr-only">Filter jenis jadwal</label>
            <x-select id="filter-kind" name="kind">
                <option value="">Semua Jenis</option>
                @foreach ($kinds as $kVal => $kLabel)
                    <option value="{{ $kVal }}" @selected(($selectedKind ?? '') === $kVal)>{{ $kLabel }}</option>
                @endforeach
            </x-select>
        </div>

        <label class="min-h-12 md:min-h-11 inline-flex items-center gap-2.5 rounded-[10px] border-[1.5px] border-n-400 bg-surface px-3.5 py-2 text-sm font-semibold text-n-900 cursor-pointer">
            <input type="checkbox" name="without_teacher" value="1" @checked($onlyWithoutTeacher) class="size-5 rounded border-n-400 text-brand-700">
            <span>Hanya Tanpa Guru</span>
        </label>

        <x-button type="submit" variant="secondary" icon="filter">Terapkan Filter</x-button>
    </form>
</x-filter-bar>

<x-card title="Tambah Jadwal Blok / Perwalian Baru" class="mb-6">
    @error('schedule')
        <x-alert variant="danger" title="Jadwal Tidak Dapat Disimpan" class="mb-4">{{ $message }}</x-alert>
    @enderror

    <form method="POST" action="{{ route('admin.schedules.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
        @csrf
        <x-field label="Semester" for="sch-sem" name="semester_id" :required="true">
            <x-select id="sch-sem" name="semester_id" required>
                @foreach ($semesters as $sem)
                    <option value="{{ $sem->id }}" @selected(old('semester_id', $selectedSemesterId) == $sem->id)>{{ $sem->academicYear->name }} - {{ $sem->name }}</option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Jenis Jadwal" for="sch-kind" name="kind" :required="true">
            <x-select id="sch-kind" name="kind" required>
                @foreach ($kinds as $kVal => $kLabel)
                    <option value="{{ $kVal }}" @selected(old('kind', 'pelajaran') === $kVal)>{{ $kLabel }}</option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Rombel" for="sch-cg" name="class_group_id" :required="true">
            <x-select id="sch-cg" name="class_group_id" required>
                @foreach ($classGroups as $cg)
                    <option value="{{ $cg->id }}" data-homeroom="{{ $cg->homeroom_teacher_id }}" data-grade="{{ $cg->grade }}" @selected(old('class_group_id') == $cg->id)>
                        {{ $cg->name }}{{ $cg->homeroomTeacher ? ' (Wali: ' . $cg->homeroomTeacher->name . ')' : '' }}
                    </option>
                @endforeach
            </x-select>
        </x-field>

        <div class="lg:col-span-2">
            <x-field label="Mata Pelajaran" for="sch-sub" name="subject_id" :required="true">
                <x-select id="sch-sub" name="subject_id" required>
                    @foreach ($subjects as $sub)
                        <option value="{{ $sub->id }}" data-name="{{ mb_strtolower($sub->name) }}" data-grade="{{ $sub->grade }}" @selected(old('subject_id') == $sub->id)>
                            {{ $sub->name }} (Kls {{ $sub->grade }} / {{ $sub->program?->code ?? 'Umum' }})
                        </option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <x-field label="Pengulangan" for="sch-rec" name="recurrence_weeks" :required="true">
            <x-select id="sch-rec" name="recurrence_weeks">
                <option value="1" @selected(old('recurrence_weeks', '1') == '1')>Tiap Minggu</option>
                <option value="2" @selected(old('recurrence_weeks') == '2')>Tiap 2 Minggu</option>
            </x-select>
        </x-field>

        <div class="lg:col-span-2">
            <x-field label="Guru Pengampu" for="sch-teacher" name="teacher_id" :optional="true" hint="Untuk Perwalian, wajib sama dengan Guru Wali rombel.">
                <x-select id="sch-teacher" name="teacher_id">
                    <option value="">-- Belum Ada Guru (Opsional) --</option>
                    @foreach ($teachers as $t)
                        <option value="{{ $t->id }}" @selected(old('teacher_id') == $t->id)>{{ $t->name }}</option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <div id="sch-anchor-wrap" class="lg:col-span-2 {{ old('kind') === 'perwalian' || old('recurrence_weeks') == '2' ? '' : 'hidden' }}">
            <x-field label="Tanggal Acuan Pekan Pertama" for="sch-anchor" name="anchor_date" :required="true" hint="Wajib diisi untuk jadwal 2-mingguan (mis. Senin pekan ke-1).">
                <x-input id="sch-anchor" type="date" name="anchor_date" value="{{ old('anchor_date') }}" />
            </x-field>
        </div>

        <div id="sch-replaces-wrap" class="lg:col-span-2 {{ old('kind') === 'perwalian' ? '' : 'hidden' }}">
            <x-field label="Menggantikan Pelajaran (Opsional)" for="sch-replaces" name="replaces_schedule_id" :optional="true" hint="Kosongkan jika memakai slot sendiri; pilih pelajaran jika menggantikan jamnya pada pekan perwalian.">
                <x-select id="sch-replaces" name="replaces_schedule_id">
                    <option value="">-- Slot Sendiri (Tidak Menggantikan Pelajaran) --</option>
                    @foreach ($pelajaranSchedules as $pSch)
                        <option value="{{ $pSch->id }}"
                            data-cg="{{ $pSch->class_group_id }}"
                            data-day="{{ $pSch->day_of_week }}"
                            data-ps="{{ $pSch->period_start }}"
                            data-pe="{{ $pSch->period_end }}"
                            data-sa="{{ substr($pSch->starts_at, 0, 5) }}"
                            data-ea="{{ substr($pSch->ends_at, 0, 5) }}"
                            data-room="{{ $pSch->room }}"
                            @selected(old('replaces_schedule_id') == $pSch->id)>
                            {{ $pSch->classGroup->name }} · {{ $pSch->dayName() }} Jam {{ $pSch->period_start }}–{{ $pSch->period_end }} · {{ $pSch->subject->name }}
                        </option>
                    @endforeach
                </x-select>
            </x-field>
        </div>

        <x-field label="Hari" for="sch-day" name="day_of_week" :required="true">
            <x-select id="sch-day" name="day_of_week" required>
                @foreach ($dayNames as $num => $label)
                    <option value="{{ $num }}" @selected(old('day_of_week') == $num)>{{ $label }}</option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Jam Mulai" for="sch-ps" name="period_start" :required="true">
            <x-input id="sch-ps" type="number" name="period_start" min="1" max="15" value="{{ old('period_start', 1) }}" required />
        </x-field>

        <x-field label="Jam Selesai" for="sch-pe" name="period_end" :required="true">
            <x-input id="sch-pe" type="number" name="period_end" min="1" max="15" value="{{ old('period_end', 2) }}" required />
        </x-field>

        <x-field label="Waktu Mulai" for="sch-sa" name="starts_at" :required="true">
            <x-input id="sch-sa" type="time" name="starts_at" value="{{ old('starts_at', '07:00') }}" required />
        </x-field>

        <x-field label="Waktu Selesai" for="sch-ea" name="ends_at" :required="true">
            <x-input id="sch-ea" type="time" name="ends_at" value="{{ old('ends_at', '08:30') }}" required />
        </x-field>

        <x-field label="Ruang / Bengkel" for="sch-room" name="room" :optional="true">
            <x-input id="sch-room" name="room" value="{{ old('room') }}" placeholder="Contoh: Lab Komputer 1" />
        </x-field>

        <div class="sm:col-span-2 lg:col-span-6 flex justify-end pt-1">
            <x-button type="submit" variant="primary" icon="plus">Simpan Jadwal Blok</x-button>
        </div>
    </form>
</x-card>

<x-table caption="Daftar jadwal blok dan perwalian">
    <thead class="bg-n-50 text-sm font-semibold text-n-700 sticky top-0">
        <tr>
            <th scope="col" class="px-5 py-3.5">Hari, Jam &amp; Pola</th>
            <th scope="col" class="px-5 py-3.5">Rombel</th>
            <th scope="col" class="px-5 py-3.5">Mata Pelajaran / Jenis</th>
            <th scope="col" class="px-5 py-3.5">Pengampu &amp; Ruang</th>
            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-n-200">
        @forelse ($schedules as $sch)
            @php($needsReview = $sch->needsReplacementReview())
            <tr class="hover:bg-brand-50/40 transition-colors duration-150 {{ $sch->teacher_id === null ? 'bg-danger-50/35' : ($needsReview ? 'bg-warn-50/45' : '') }}">
                <td class="px-5 py-4 num-tabular">
                    <div class="font-semibold text-n-900">{{ $sch->dayName() }}, {{ $sch->periodLabel() }}</div>
                    <div class="text-sm text-n-600">{{ substr($sch->starts_at, 0, 5) }}–{{ substr($sch->ends_at, 0, 5) }}</div>
                    @if (($sch->recurrence_weeks ?? 1) > 1)
                        <div class="mt-1 text-sm font-medium text-brand-800">
                            Setiap {{ $sch->recurrence_weeks }} minggu
                            @if ($sch->anchor_date)
                                (acuan {{ $sch->anchor_date->format('d/m/Y') }})
                            @endif
                        </div>
                    @endif
                </td>
                <td class="px-5 py-4 font-semibold text-n-900">{{ $sch->classGroup->name }}</td>
                <td class="px-5 py-4 text-n-900">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{ $sch->subject->name }}</span>
                        @if ($sch->isPerwalian())
                            <x-status-badge tone="info" icon="users">Perwalian</x-status-badge>
                        @endif
                    </div>
                    @if ($sch->replaces_schedule_id)
                        @php($repTarget = $sch->replacedScheduleWithTrashed)
                        <div class="mt-1 text-sm text-n-600">
                            Menggantikan: <strong>{{ $repTarget?->subject?->name ?? 'Jadwal #' . $sch->replaces_schedule_id }}</strong>
                        </div>
                        @if ($needsReview)
                            <div class="mt-1">
                                <x-status-badge tone="warn" icon="warn">Perlu Ditinjau</x-status-badge>
                            </div>
                        @endif
                    @endif
                </td>
                <td class="px-4 py-3.5">
                    <form method="POST" action="{{ route('admin.schedules.update', $sch) }}" class="flex flex-wrap xl:flex-nowrap items-center gap-2">
                        @csrf @method('PUT')
                        <select name="teacher_id" aria-label="Pilih guru untuk jadwal {{ $sch->classGroup->name }}"
                            class="min-h-10 min-w-[11rem] flex-1 max-w-[14rem] rounded-lg border-[1.5px] border-n-400 bg-surface px-2.5 py-1.5 text-sm text-n-900">
                            <option value="">BELUM ADA GURU</option>
                            @foreach ($teachers as $t)
                                <option value="{{ $t->id }}" @selected($sch->teacher_id === $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="room" value="{{ $sch->room }}" placeholder="Ruang" aria-label="Ruang jadwal"
                            class="min-h-10 w-28 shrink-0 rounded-lg border-[1.5px] border-n-400 bg-surface px-2.5 py-1.5 text-sm text-n-900">
                        <x-button type="submit" size="sm" variant="secondary" class="shrink-0">Perbarui</x-button>
                        @if ($sch->teacher_id === null)
                            <x-status-badge tone="danger" icon="warn">Tanpa Guru</x-status-badge>
                        @endif
                    </form>
                </td>
                <td class="px-5 py-4 text-right">
                    <button type="button"
                        onclick="openConfirmModal({
                            formId: 'del-sch-{{ $sch->id }}',
                            title: 'Hapus Jadwal Blok',
                            summary: '{{ $sch->dayName() }} · {{ $sch->classGroup->name }} — {{ $sch->subject->name }}',
                            message: 'Jadwal blok akan dinonaktifkan (soft delete). Jurnal yang sudah terisi tetap tersimpan di arsip.',
                            submitLabel: 'Ya, Nonaktifkan',
                            variant: 'danger',
                            showNote: false
                        })"
                        class="min-h-10 px-3 py-1.5 rounded-lg text-sm font-semibold text-danger-700 hover:bg-danger-50 cursor-pointer">
                        Hapus
                    </button>
                    <form id="del-sch-{{ $sch->id }}" method="POST" action="{{ route('admin.schedules.destroy', $sch) }}" class="hidden">
                        @csrf @method('DELETE')
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-empty-state icon="clock" title="Tidak ada jadwal blok pada filter ini" description="Ubah filter semester/rombel atau tambahkan jadwal blok baru di atas." />
                </td>
            </tr>
        @endforelse
    </tbody>
</x-table>

<x-pagination :paginator="$schedules" />

@if (($trashedSchedules ?? collect())->isNotEmpty())
    <x-card class="mt-6" title="Arsip Jadwal Blok Dinonaktifkan ({{ $trashedSchedules->count() }})">
        <div class="divide-y divide-n-200 text-sm">
            @foreach ($trashedSchedules as $ts)
                <div class="py-2.5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <strong class="text-n-900">{{ $ts->dayName() }} · {{ $ts->periodLabel() }}</strong>
                        <span class="text-n-700">{{ $ts->classGroup?->name }} — {{ $ts->subject?->name }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.schedules.restore', $ts->id) }}">
                        @csrf
                        <x-button type="submit" size="sm" variant="secondary" icon="undo">Pulihkan</x-button>
                    </form>
                </div>
            @endforeach
        </div>
    </x-card>
@endif

<script>
    (function () {
        const kindSel = document.getElementById('sch-kind');
        const recSel = document.getElementById('sch-rec');
        const cgSel = document.getElementById('sch-cg');
        const subSel = document.getElementById('sch-sub');
        const teacherSel = document.getElementById('sch-teacher');
        const anchorWrap = document.getElementById('sch-anchor-wrap');
        const replacesWrap = document.getElementById('sch-replaces-wrap');
        const replacesSel = document.getElementById('sch-replaces');

        function syncPerwalianFields() {
            const isPerwalian = kindSel?.value === 'perwalian';
            if (isPerwalian && recSel) {
                recSel.value = '2';
            }
            const showAnchor = isPerwalian || recSel?.value === '2';
            anchorWrap?.classList.toggle('hidden', !showAnchor);
            replacesWrap?.classList.toggle('hidden', !isPerwalian);

            if (isPerwalian && cgSel) {
                const cgOpt = cgSel.options[cgSel.selectedIndex];
                if (cgOpt?.dataset.homeroom && teacherSel) {
                    teacherSel.value = cgOpt.dataset.homeroom;
                }
                if (cgOpt?.dataset.grade && subSel) {
                    for (const opt of subSel.options) {
                        if (opt.dataset.name === 'perwalian' && opt.dataset.grade === cgOpt.dataset.grade) {
                            subSel.value = opt.value;
                            break;
                        }
                    }
                }
            }
        }

        replacesSel?.addEventListener('change', () => {
            const opt = replacesSel.options[replacesSel.selectedIndex];
            if (!replacesSel.value || !opt) return;
            if (cgSel && opt.dataset.cg) {
                cgSel.value = opt.dataset.cg;
                syncPerwalianFields();
            }
            if (opt.dataset.day) document.getElementById('sch-day').value = opt.dataset.day;
            if (opt.dataset.ps) document.getElementById('sch-ps').value = opt.dataset.ps;
            if (opt.dataset.pe) document.getElementById('sch-pe').value = opt.dataset.pe;
            if (opt.dataset.sa) document.getElementById('sch-sa').value = opt.dataset.sa;
            if (opt.dataset.ea) document.getElementById('sch-ea').value = opt.dataset.ea;
            if (opt.dataset.room) document.getElementById('sch-room').value = opt.dataset.room;
        });

        kindSel?.addEventListener('change', syncPerwalianFields);
        recSel?.addEventListener('change', syncPerwalianFields);
        cgSel?.addEventListener('change', syncPerwalianFields);
        syncPerwalianFields();
    })();
</script>
@endsection
