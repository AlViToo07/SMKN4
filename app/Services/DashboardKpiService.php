<?php

namespace App\Services;

use App\Models\ClassGroup;
use App\Models\CocurricularJournal;
use App\Models\CocurricularSession;
use App\Models\CocurricularSessionFacilitator;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Support\SessionStatus;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class DashboardKpiService
{
    /**
     * Konteks hari efektif & hari libur untuk satu tanggal (ringan, dipakai dashboard guru).
     *
     * @param  array<int, string>|null  $holidayDates
     * @return array<string, mixed>
     */
    public function effectiveDayContext(CarbonInterface $date, ?Semester $semester = null, ?array $holidayDates = null): array
    {
        $dateStr = $date->toDateString();

        $semester ??= Semester::query()
            ->where('starts_on', '<=', $dateStr)
            ->where('ends_on', '>=', $dateStr)
            ->with('academicYear')
            ->first()
            ?? Semester::query()->with('academicYear')->where('is_current', true)->first();

        $holidays = collect();
        if ($semester && $holidayDates === null) {
            $holidays = Holiday::query()
                ->where('semester_id', $semester->id)
                ->get(['id', 'semester_id', 'date', 'type', 'note']);
            $holidayDates = $holidays->map(fn (Holiday $h) => $h->date->toDateString())->all();
            $holiday = $holidays->first(fn (Holiday $h) => $h->date->toDateString() === $dateStr);
        } else {
            $holidayDates ??= [];
            $holiday = ($semester && in_array($dateStr, $holidayDates, true))
                ? Holiday::query()->where('semester_id', $semester->id)->whereDate('date', $dateStr)->first()
                : null;
        }

        return [
            'date' => $dateStr,
            'semester' => $semester,
            'holiday' => $holiday,
            'holiday_dates' => $holidayDates,
            'is_effective_day' => $date->dayOfWeekIso <= 5 && $holiday === null,
        ];
    }

    /**
     * Monitoring kinerja pengisian jurnal pembelajaran untuk satu tanggal.
     *
     * @param  array<int, string>|null  $holidayDates
     * @return array<string, mixed>
     */
    public function forDate(CarbonInterface $date, ?Semester $semester = null, ?array $holidayDates = null): array
    {
        $ctx = $this->effectiveDayContext($date, $semester, $holidayDates);
        $semester = $ctx['semester'];
        $holiday = $ctx['holiday'];
        $holidayDates = $ctx['holiday_dates'];
        $isEffectiveDay = $ctx['is_effective_day'];
        $dateStr = $ctx['date'];

        $activeSchedules = $semester
            ? Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('kind', Schedule::KIND_PELAJARAN)
                ->where('active', true)
            : null;

        // KPI 3: ketersediaan guru pada jadwal aktif (pelajaran).
        $totalActive = $activeSchedules ? (clone $activeSchedules)->count() : 0;
        $assigned = $activeSchedules ? (clone $activeSchedules)->whereNotNull('teacher_id')->count() : 0;

        $schedulesWithoutTeacher = $activeSchedules
            ? (clone $activeSchedules)->whereNull('teacher_id')
                ->with(['classGroup.program', 'subject'])
                ->orderBy('day_of_week')->orderBy('period_start')->get()
            : collect();

        $daySchedules = ($activeSchedules && $isEffectiveDay)
            ? (clone $activeSchedules)->where('day_of_week', $date->dayOfWeekIso)
                ->with(['classGroup.program', 'subject', 'teacher', 'semester', 'replacedBySchedules.semester'])
                ->orderBy('period_start')->get()
                ->filter(fn (Schedule $s) => $s->occursOn($date, $holidayDates))
                ->values()
            : collect();

        $dayJournals = TeacherJournal::query()
            ->where('kind', TeacherJournal::KIND_PELAJARAN)
            ->whereDate('date', $dateStr)
            ->with(['teacher', 'classGroup.program', 'subject'])
            ->get();

        $journalsBySchedule = $dayJournals->whereNotNull('schedule_id')->keyBy('schedule_id');

        // Jadwal yang diisi dengan status non-target (mis. class_activity pada Tahap 2) tidak masuk target KPI 1-4.
        $targetSchedules = $daySchedules->reject(function (Schedule $s) use ($journalsBySchedule): bool {
            $journal = $journalsBySchedule->get($s->id);

            return $journal !== null && ! SessionStatus::countsAsTarget($journal->session_status);
        })->values();

        $targetJournals = $dayJournals->filter(
            fn (TeacherJournal $j) => SessionStatus::countsAsTarget($j->session_status)
        );

        $unfilledJournals = $daySchedules
            ->reject(fn (Schedule $s) => $journalsBySchedule->has($s->id))
            ->values();

        $filledScheduled = $targetSchedules->filter(fn (Schedule $s) => $journalsBySchedule->has($s->id))->count();
        $completed = $targetJournals->whereIn('status', [TeacherJournal::STATUS_SIGNED, TeacherJournal::STATUS_VALIDATED])->count();
        $validated = $dayJournals->where('status', TeacherJournal::STATUS_VALIDATED)->count();
        $waitingValidation = $dayJournals->where('status', TeacherJournal::STATUS_SIGNED)->count();

        // KPI 1: guru terjadwal yang sudah mengisi jurnal (terlaksana/diganti).
        $scheduledTeacherIds = $targetSchedules->pluck('teacher_id')->filter()->unique();
        $presentTeacherIds = $targetJournals
            ->filter(fn (TeacherJournal $j) => SessionStatus::countsAsTeaching($j->session_status))
            ->pluck('teacher_id')->filter()->unique();
        $presentTeacherCount = $scheduledTeacherIds->intersect($presentTeacherIds)->count();

        return [
            'date' => $dateStr,
            'semester' => $semester,
            'is_effective_day' => $isEffectiveDay,
            'holiday' => $holiday,
            'holiday_dates' => $holidayDates,
            'kpi_teacher_attendance' => [
                'present' => $presentTeacherCount,
                'scheduled' => $scheduledTeacherIds->count(),
                'percentage' => $this->pct($presentTeacherCount, $scheduledTeacherIds->count()),
            ],
            'kpi_journal_filled' => [
                'filled' => $filledScheduled,
                'scheduled' => $targetSchedules->count(),
                'percentage' => $this->pct($filledScheduled, $targetSchedules->count()),
            ],
            'kpi_teacher_availability' => [
                'assigned' => $assigned,
                'total' => $totalActive,
                'percentage' => $this->pct($assigned, $totalActive),
            ],
            'kpi_journal_execution' => [
                'completed' => $completed,
                'scheduled' => $targetSchedules->count(),
                'percentage' => $this->pct($completed, $targetSchedules->count()),
            ],
            'journal_summary' => [
                'total' => $dayJournals->count(),
                'validated' => $validated,
                'waiting_validation' => $waitingValidation,
                'teacher_absent' => $dayJournals->filter(fn (TeacherJournal $j) => SessionStatus::requiresReason($j->session_status))->count(),
            ],
            'schedules_without_teacher' => $schedulesWithoutTeacher,
            'unfilled_journals' => $unfilledJournals,
        ];
    }

    /**
     * Kinerja setiap guru pada rentang tanggal: jadwal vs jurnal terisi, disahkan, divalidasi.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function teacherPerformance(CarbonInterface $from, CarbonInterface $to, ?Semester $semester = null): Collection
    {
        $semester ??= Semester::current();

        $holidays = $semester
            ? Holiday::query()->where('semester_id', $semester->id)
                ->pluck('date')->map(fn ($d) => $d->toDateString())->all()
            : [];

        $effectiveDatesByDow = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            if ($d->dayOfWeekIso <= 5 && ! in_array($d->toDateString(), $holidays, true)) {
                $effectiveDatesByDow[$d->dayOfWeekIso][] = [
                    'str' => $d->toDateString(),
                    'monday' => $d->copy()->startOfWeek(CarbonInterface::MONDAY),
                ];
            }
        }

        $schedules = $semester
            ? Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('kind', Schedule::KIND_PELAJARAN)
                ->where('active', true)
                ->whereNotNull('teacher_id')
                ->with(['semester'])
                ->get()
            : collect();

        $replacedMap = [];
        if ($semester) {
            $perwalianReplacers = Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('kind', Schedule::KIND_PERWALIAN)
                ->where('active', true)
                ->whereNotNull('replaces_schedule_id')
                ->with('semester')
                ->get();

            foreach ($perwalianReplacers as $rep) {
                $repDowDates = $effectiveDatesByDow[$rep->day_of_week] ?? [];
                if ($repDowDates === []) {
                    continue;
                }
                $repAnchor = $rep->anchor_date ?? $rep->semester?->starts_on;
                $repAnchorMonday = $repAnchor ? Carbon::parse($repAnchor->toDateString())->startOfWeek(CarbonInterface::MONDAY) : null;
                $repRecurrence = max(1, (int) ($rep->recurrence_weeks ?: 1));

                foreach ($repDowDates as $dInfo) {
                    if ($repRecurrence > 1 && $repAnchorMonday) {
                        $weeksDiff = intdiv((int) $repAnchorMonday->diffInDays($dInfo['monday'], false), 7);
                        if (abs($weeksDiff) % $repRecurrence !== 0) {
                            continue;
                        }
                    }
                    $replacedMap[(int) $rep->replaces_schedule_id][$dInfo['str']] = true;
                }
            }
        }

        $journalsCollection = TeacherJournal::query()
            ->where('kind', TeacherJournal::KIND_PELAJARAN)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->whereNotNull('teacher_id')
            ->get();

        $excludedScheduleDates = [];
        foreach ($journalsCollection as $j) {
            if ($j->schedule_id && ! SessionStatus::countsAsTarget($j->session_status)) {
                $excludedScheduleDates[$j->schedule_id . ':' . $j->date->toDateString()] = true;
            }
        }

        $expectedByTeacher = [];
        foreach ($schedules as $s) {
            $dowDates = $effectiveDatesByDow[$s->day_of_week] ?? [];
            if ($dowDates === []) {
                continue;
            }

            $recurrence = max(1, (int) ($s->recurrence_weeks ?: 1));
            $anchorMonday = null;
            if ($recurrence > 1) {
                $anchor = $s->anchor_date ?? $s->semester?->starts_on;
                if ($anchor) {
                    $anchorMonday = Carbon::parse($anchor->toDateString())->startOfWeek(CarbonInterface::MONDAY);
                }
            }

            foreach ($dowDates as $dInfo) {
                $dateStr = $dInfo['str'];
                if (isset($excludedScheduleDates[$s->id . ':' . $dateStr]) || isset($replacedMap[$s->id][$dateStr])) {
                    continue;
                }
                if ($recurrence > 1 && $anchorMonday) {
                    $weeksDiff = intdiv((int) $anchorMonday->diffInDays($dInfo['monday'], false), 7);
                    if (abs($weeksDiff) % $recurrence !== 0) {
                        continue;
                    }
                }
                $expectedByTeacher[$s->teacher_id] = ($expectedByTeacher[$s->teacher_id] ?? 0) + 1;
            }
        }

        $journals = $journalsCollection->groupBy('teacher_id');

        return Teacher::query()->where('active', true)->orderBy('name')->get()
            ->map(function (Teacher $t) use ($expectedByTeacher, $journals): array {
                $mineAll = $journals->get($t->id, collect());
                $mine = $mineAll->filter(fn (TeacherJournal $j) => SessionStatus::countsAsTarget($j->session_status));
                $expected = $expectedByTeacher[$t->id] ?? 0;
                $filled = $mine->count();

                return [
                    'teacher' => $t,
                    'expected' => $expected,
                    'filled' => $filled,
                    'fill_rate' => $this->pct(min($filled, $expected), $expected),
                    'signed' => $mine->where('status', TeacherJournal::STATUS_SIGNED)->count(),
                    'validated' => $mine->where('status', TeacherJournal::STATUS_VALIDATED)->count(),
                    'returned' => $mine->where('status', TeacherJournal::STATUS_RETURNED)->count(),
                    'draft' => $mine->where('status', TeacherJournal::STATUS_DRAFT)->count(),
                    'absent' => $mine->filter(fn (TeacherJournal $j) => SessionStatus::requiresReason($j->session_status))->count(),
                    'class_activity' => $mineAll->where('session_status', TeacherJournal::SESSION_CLASS_ACTIVITY)->count(),
                ];
            })
            ->filter(fn (array $r) => $r['expected'] > 0 || $r['filled'] > 0)
            ->values();
    }

    /**
     * Ringkasan Perwalian pada satu tanggal (terpisah dari KPI 1-4).
     *
     * @param  array<int, string>|null  $holidayDates
     * @return array<string, int>
     */
    public function perwalianSummaryForDate(CarbonInterface $date, ?Semester $semester = null, ?array $holidayDates = null): array
    {
        $semester ??= Semester::query()
            ->where('starts_on', '<=', $date->toDateString())
            ->where('ends_on', '>=', $date->toDateString())
            ->first()
            ?? Semester::current();

        $holidayDates ??= $semester
            ? Holiday::query()->where('semester_id', $semester->id)->pluck('date')->map(fn ($d) => $d->toDateString())->all()
            : [];

        $scheduledCount = 0;
        if ($semester && $date->dayOfWeekIso <= 5 && ! in_array($date->toDateString(), $holidayDates, true)) {
            $scheduledCount = Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('kind', Schedule::KIND_PERWALIAN)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->where('active', true)
                ->with('semester')
                ->get()
                ->filter(fn (Schedule $s) => $s->occursOn($date, $holidayDates))
                ->count();
        }

        $journals = TeacherJournal::query()
            ->where('kind', TeacherJournal::KIND_PERWALIAN)
            ->whereDate('date', $date->toDateString())
            ->get();

        return [
            'scheduled' => $scheduledCount,
            'filled' => $journals->count(),
            'waiting_validation' => $journals->where('status', TeacherJournal::STATUS_SIGNED)->count(),
            'validated' => $journals->where('status', TeacherJournal::STATUS_VALIDATED)->count(),
        ];
    }

    /**
     * Ringkasan Kokurikuler pada satu tanggal (terpisah dari KPI 1-4).
     *
     * @return array<string, int>
     */
    public function cocurricularSummaryForDate(CarbonInterface $date, ?Semester $semester = null): array
    {
        $sessions = CocurricularSession::query()
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->whereDate('date', $date->toDateString())
            ->get();

        $waitingValidation = CocurricularJournal::query()
            ->where('status', CocurricularJournal::STATUS_SIGNED)
            ->count();

        return [
            'planned' => $sessions->where('status', CocurricularSession::STATUS_PLANNED)->count(),
            'held' => $sessions->where('status', CocurricularSession::STATUS_HELD)->count(),
            'cancelled' => $sessions->where('status', CocurricularSession::STATUS_CANCELLED)->count(),
            'waiting_validation' => $waitingValidation,
        ];
    }

    /**
     * Rekap kinerja Perwalian per guru wali & rombel serta peringatan pembinaan.
     *
     * @return array{
     *   rows: Collection<int, array<string, mixed>>,
     *   without_homeroom: Collection<int, ClassGroup>,
     *   without_schedule: Collection<int, ClassGroup>,
     *   stale_guidance: Collection<int, array<string, mixed>>
     * }
     */
    public function perwalianPerformance(CarbonInterface $from, CarbonInterface $to, ?Semester $semester = null): array
    {
        $semester ??= Semester::current();

        $holidays = $semester
            ? Holiday::query()->where('semester_id', $semester->id)
                ->pluck('date')->map(fn ($d) => $d->toDateString())->all()
            : [];

        $effectiveDatesByDow = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            if ($d->dayOfWeekIso <= 5 && ! in_array($d->toDateString(), $holidays, true)) {
                $effectiveDatesByDow[$d->dayOfWeekIso][] = $d->copy()->startOfWeek(CarbonInterface::MONDAY);
            }
        }

        $classGroups = ClassGroup::query()
            ->when($semester, fn ($q) => $q->where('academic_year_id', $semester->academic_year_id))
            ->where('active', true)
            ->with(['program', 'homeroomTeacher'])
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        $perwalianSchedules = $semester
            ? Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('kind', Schedule::KIND_PERWALIAN)
                ->where('active', true)
                ->with('semester')
                ->get()
            : collect();

        $perwalianJournalsInRange = TeacherJournal::query()
            ->where('kind', TeacherJournal::KIND_PERWALIAN)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get()
            ->groupBy('class_group_id');

        $latestDatesByClass = TeacherJournal::query()
            ->where('kind', TeacherJournal::KIND_PERWALIAN)
            ->whereIn('class_group_id', $classGroups->pluck('id'))
            ->selectRaw('class_group_id, MAX(date) as last_date')
            ->groupBy('class_group_id')
            ->pluck('last_date', 'class_group_id');

        $withoutHomeroom = $classGroups->filter(fn (ClassGroup $cg) => $cg->homeroom_teacher_id === null)->values();

        $scheduledClassIds = $perwalianSchedules->pluck('class_group_id')->unique()->all();
        $withoutSchedule = $classGroups
            ->filter(fn (ClassGroup $cg) => $cg->homeroom_teacher_id !== null && ! in_array($cg->id, $scheduledClassIds, true))
            ->values();

        $cutoff = $to->copy()->subDays(28);
        $staleGuidance = collect();

        $rows = $classGroups
            ->filter(fn (ClassGroup $cg) => $cg->homeroom_teacher_id !== null)
            ->map(function (ClassGroup $cg) use ($perwalianSchedules, $effectiveDatesByDow, $perwalianJournalsInRange, $latestDatesByClass, $cutoff, &$staleGuidance): array {
                $cgSchedules = $perwalianSchedules->where('class_group_id', $cg->id);
                $expected = 0;
                foreach ($cgSchedules as $s) {
                    $dowMondays = $effectiveDatesByDow[$s->day_of_week] ?? [];
                    if ($dowMondays === []) {
                        continue;
                    }
                    $recurrence = max(1, (int) ($s->recurrence_weeks ?: 1));
                    $anchor = $s->anchor_date ?? $s->semester?->starts_on;
                    $anchorMonday = ($recurrence > 1 && $anchor)
                        ? Carbon::parse($anchor->toDateString())->startOfWeek(CarbonInterface::MONDAY)
                        : null;

                    foreach ($dowMondays as $targetMonday) {
                        if ($recurrence > 1 && $anchorMonday) {
                            $weeksDiff = intdiv((int) $anchorMonday->diffInDays($targetMonday, false), 7);
                            if (abs($weeksDiff) % $recurrence !== 0) {
                                continue;
                            }
                        }
                        $expected++;
                    }
                }

                $mineAll = $perwalianJournalsInRange->get($cg->id, collect());
                $mine = $mineAll->filter(fn (TeacherJournal $j) => SessionStatus::countsAsTarget($j->session_status));
                $filled = $mine->count();

                $rawLastDate = $latestDatesByClass->get($cg->id);
                $lastDate = $rawLastDate ? Carbon::parse((string) $rawLastDate) : null;

                if ($cgSchedules->isNotEmpty() && ($lastDate === null || $lastDate->lt($cutoff))) {
                    $staleGuidance->push([
                        'class_group' => $cg,
                        'teacher' => $cg->homeroomTeacher,
                        'last_date' => $lastDate,
                    ]);
                }

                return [
                    'teacher' => $cg->homeroomTeacher,
                    'class_group' => $cg,
                    'expected' => $expected,
                    'filled' => $filled,
                    'fill_rate' => $this->pct(min($filled, $expected), $expected),
                    'draft' => $mine->where('status', TeacherJournal::STATUS_DRAFT)->count(),
                    'signed' => $mine->where('status', TeacherJournal::STATUS_SIGNED)->count(),
                    'validated' => $mine->where('status', TeacherJournal::STATUS_VALIDATED)->count(),
                    'returned' => $mine->where('status', TeacherJournal::STATUS_RETURNED)->count(),
                    'absent' => $mine->filter(fn (TeacherJournal $j) => SessionStatus::requiresReason($j->session_status))->count(),
                    'last_date' => $lastDate,
                ];
            })
            ->values();

        return [
            'rows' => $rows,
            'without_homeroom' => $withoutHomeroom,
            'without_schedule' => $withoutSchedule,
            'stale_guidance' => $staleGuidance,
        ];
    }

    /**
     * Rekap kinerja Kokurikuler per guru pelaksana (wali kelas / pendamping) dan per kegiatan.
     *
     * @return array{
     *   by_facilitator: Collection<int, array<string, mixed>>,
     *   by_activity: Collection<int, array<string, mixed>>,
     *   overdue_without_journal: Collection<int, CocurricularSession>
     * }
     */
    public function cocurricularPerformance(CarbonInterface $from, CarbonInterface $to, ?Semester $semester = null): array
    {
        $semester ??= Semester::current();

        $journals = CocurricularJournal::query()
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->with(['teacher', 'activityMaster', 'classGroups'])
            ->orderBy('date')
            ->orderBy('starts_at')
            ->get();

        // 1. Per guru pelaksana (Wali Kelas / Pendamping)
        $byFacilitator = $journals
            ->groupBy('teacher_id')
            ->map(function (Collection $group): array {
                /** @var CocurricularJournal $first */
                $first = $group->first();

                return [
                    'teacher' => $first->teacher,
                    'filled' => $group->count(),
                    'wali_kelas' => $group->where('facilitator_role', CocurricularJournal::ROLE_WALI_KELAS)->count(),
                    'pendamping' => $group->where('facilitator_role', CocurricularJournal::ROLE_PENDAMPING)->count(),
                    'draft' => $group->where('status', CocurricularJournal::STATUS_DRAFT)->count(),
                    'signed' => $group->where('status', CocurricularJournal::STATUS_SIGNED)->count(),
                    'validated' => $group->where('status', CocurricularJournal::STATUS_VALIDATED)->count(),
                    'returned' => $group->where('status', CocurricularJournal::STATUS_RETURNED)->count(),
                ];
            })
            ->sortBy(fn (array $r) => $r['teacher']?->name ?? '')
            ->values();

        // 2. Per kegiatan (dikelompokkan berdasarkan Master Kegiatan atau Judul)
        $byActivity = $journals
            ->groupBy(fn (CocurricularJournal $j) => $j->cocurricular_activity_id ? ('master-' . $j->cocurricular_activity_id) : ('title-' . mb_strtolower(trim($j->title))))
            ->map(function (Collection $group): array {
                /** @var CocurricularJournal $first */
                $first = $group->first();

                return [
                    'title' => $first->activityMaster?->name ?? $first->title,
                    'is_master' => $first->cocurricular_activity_id !== null,
                    'mode' => $first->mode,
                    'journals_count' => $group->count(),
                    'draft' => $group->where('status', CocurricularJournal::STATUS_DRAFT)->count(),
                    'signed' => $group->where('status', CocurricularJournal::STATUS_SIGNED)->count(),
                    'validated' => $group->where('status', CocurricularJournal::STATUS_VALIDATED)->count(),
                    'returned' => $group->where('status', CocurricularJournal::STATUS_RETURNED)->count(),
                ];
            })
            ->values();

        // 3. Sesi lewat tanpa jurnal sama sekali
        $todayStr = now()->toDateString();
        $overdueWithoutJournal = CocurricularSession::query()
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->whereDate('date', '<', $todayStr)
            ->where('status', CocurricularSession::STATUS_PLANNED)
            ->doesntHave('journals')
            ->with(['facilitators.teacher'])
            ->get();

        return [
            'by_facilitator' => $byFacilitator,
            'by_activity' => $byActivity,
            'overdue_without_journal' => $overdueWithoutJournal,
        ];
    }

    private function pct(int $part, int $total): ?float
    {
        return $total > 0 ? round($part / $total * 100, 1) : null;
    }
}
