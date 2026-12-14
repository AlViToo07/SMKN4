<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class DashboardKpiService
{
    /**
     * Monitoring kinerja pengisian jurnal pembelajaran untuk satu tanggal.
     *
     * @return array<string, mixed>
     */
    public function forDate(CarbonInterface $date, ?Semester $semester = null): array
    {
        $semester ??= Semester::query()
            ->where('starts_on', '<=', $date->toDateString())
            ->where('ends_on', '>=', $date->toDateString())
            ->first()
            ?? Semester::current();

        $holiday = $semester
            ? Holiday::query()->where('semester_id', $semester->id)->whereDate('date', $date->toDateString())->first()
            : null;

        $isEffectiveDay = $date->dayOfWeekIso <= 5 && $holiday === null;

        $activeSchedules = $semester
            ? Schedule::query()->where('semester_id', $semester->id)->where('active', true)
            : null;

        // KPI 3: ketersediaan guru pada jadwal aktif.
        $totalActive = $activeSchedules ? (clone $activeSchedules)->count() : 0;
        $assigned = $activeSchedules ? (clone $activeSchedules)->whereNotNull('teacher_id')->count() : 0;

        $schedulesWithoutTeacher = $activeSchedules
            ? (clone $activeSchedules)->whereNull('teacher_id')
                ->with(['classGroup.program', 'subject'])
                ->orderBy('day_of_week')->orderBy('period_start')->get()
            : collect();

        $daySchedules = ($activeSchedules && $isEffectiveDay)
            ? (clone $activeSchedules)->where('day_of_week', $date->dayOfWeekIso)
                ->with(['classGroup.program', 'subject', 'teacher'])
                ->orderBy('period_start')->get()
            : collect();

        $dayJournals = TeacherJournal::query()
            ->whereDate('date', $date->toDateString())
            ->with(['teacher', 'classGroup.program', 'subject'])
            ->get();

        $journalsBySchedule = $dayJournals->whereNotNull('schedule_id')->keyBy('schedule_id');

        $unfilledJournals = $daySchedules
            ->reject(fn (Schedule $s) => $journalsBySchedule->has($s->id))
            ->values();

        $filledScheduled = $daySchedules->filter(fn (Schedule $s) => $journalsBySchedule->has($s->id))->count();
        $completed = $dayJournals->whereIn('status', [TeacherJournal::STATUS_SIGNED, TeacherJournal::STATUS_VALIDATED])->count();
        $validated = $dayJournals->where('status', TeacherJournal::STATUS_VALIDATED)->count();
        $waitingValidation = $dayJournals->where('status', TeacherJournal::STATUS_SIGNED)->count();

        // KPI 1: guru terjadwal yang sudah mengisi jurnal (terlaksana/diganti).
        $scheduledTeacherIds = $daySchedules->pluck('teacher_id')->filter()->unique();
        $presentTeacherIds = $dayJournals
            ->whereIn('session_status', [TeacherJournal::SESSION_HELD, TeacherJournal::SESSION_REPLACED])
            ->pluck('teacher_id')->filter()->unique();
        $presentTeacherCount = $scheduledTeacherIds->intersect($presentTeacherIds)->count();

        return [
            'date' => $date->toDateString(),
            'semester' => $semester,
            'is_effective_day' => $isEffectiveDay,
            'holiday' => $holiday,
            'kpi_teacher_attendance' => [
                'present' => $presentTeacherCount,
                'scheduled' => $scheduledTeacherIds->count(),
                'percentage' => $this->pct($presentTeacherCount, $scheduledTeacherIds->count()),
            ],
            'kpi_journal_filled' => [
                'filled' => $filledScheduled,
                'scheduled' => $daySchedules->count(),
                'percentage' => $this->pct($filledScheduled, $daySchedules->count()),
            ],
            'kpi_teacher_availability' => [
                'assigned' => $assigned,
                'total' => $totalActive,
                'percentage' => $this->pct($assigned, $totalActive),
            ],
            'kpi_journal_execution' => [
                'completed' => $completed,
                'scheduled' => $daySchedules->count(),
                'percentage' => $this->pct($completed, $daySchedules->count()),
            ],
            'journal_summary' => [
                'total' => $dayJournals->count(),
                'validated' => $validated,
                'waiting_validation' => $waitingValidation,
                'teacher_absent' => $dayJournals->where('session_status', TeacherJournal::SESSION_TEACHER_ABSENT)->count(),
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
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->pluck('date')->map(fn ($d) => $d->toDateString())->all()
            : [];

        // Jumlah kemunculan tiap hari kerja (Sen-Jum) non-libur pada rentang.
        $dayCounts = array_fill(1, 5, 0);
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            if ($d->dayOfWeekIso <= 5 && ! in_array($d->toDateString(), $holidays, true)) {
                $dayCounts[$d->dayOfWeekIso]++;
            }
        }

        $schedules = $semester
            ? Schedule::query()->where('semester_id', $semester->id)->where('active', true)
                ->whereNotNull('teacher_id')->get()
            : collect();

        $expectedByTeacher = [];
        foreach ($schedules as $s) {
            $expectedByTeacher[$s->teacher_id] = ($expectedByTeacher[$s->teacher_id] ?? 0)
                + ($dayCounts[$s->day_of_week] ?? 0);
        }

        $journals = TeacherJournal::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->whereNotNull('teacher_id')
            ->get()
            ->groupBy('teacher_id');

        return Teacher::query()->where('active', true)->orderBy('name')->get()
            ->map(function (Teacher $t) use ($expectedByTeacher, $journals): array {
                $mine = $journals->get($t->id, collect());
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
                    'absent' => $mine->where('session_status', TeacherJournal::SESSION_TEACHER_ABSENT)->count(),
                ];
            })
            ->filter(fn (array $r) => $r['expected'] > 0 || $r['filled'] > 0)
            ->values();
    }

    private function pct(int $part, int $total): ?float
    {
        return $total > 0 ? round($part / $total * 100, 1) : null;
    }
}
