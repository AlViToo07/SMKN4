<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\TeacherJournal;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardKpiService
{
    /**
     * Compute the 4 SIMPJ v2 dashboard KPIs and operational lists for a given date.
     *
     * @return array{
     *   date: string,
     *   semester: ?Semester,
     *   is_effective_day: bool,
     *   holiday: ?Holiday,
     *   kpi_teacher_attendance: array{present:int, scheduled:int, percentage:?float},
     *   kpi_student_attendance: array{hadir:int, izin:int, sakit:int, alpa:int, dispensasi:int, total:int, percentage:?float},
     *   kpi_teacher_availability: array{assigned:int, total:int, percentage:?float},
     *   kpi_journal_execution: array{completed:int, scheduled:int, percentage:?float},
     *   schedules_without_teacher: Collection,
     *   unfilled_journals: Collection
     * }
     */
    public function forDate(CarbonInterface $date, ?Semester $semester = null): array
    {
        $semester ??= Semester::query()
            ->where('starts_on', '<=', $date->toDateString())
            ->where('ends_on', '>=', $date->toDateString())
            ->first()
            ?? Semester::current();

        $holiday = $semester
            ? Holiday::query()
                ->where('semester_id', $semester->id)
                ->whereDate('date', $date->toDateString())
                ->first()
            : null;

        $isEffectiveDay = $date->dayOfWeekIso <= 5 && $holiday === null;

        // KPI 3: Ketersediaan guru (berlaku kapan saja di semester aktif)
        $totalActiveSchedules = $semester
            ? Schedule::query()->where('semester_id', $semester->id)->where('active', true)->count()
            : 0;
        $assignedSchedules = $semester
            ? Schedule::query()->where('semester_id', $semester->id)->where('active', true)->whereNotNull('teacher_id')->count()
            : 0;

        $schedulesWithoutTeacher = $semester
            ? Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('active', true)
                ->whereNull('teacher_id')
                ->with(['classGroup.program', 'subject'])
                ->orderBy('day_of_week')
                ->orderBy('period_start')
                ->get()
            : collect();

        // KPI 1, 2, 4 pada tanggal terpilih
        $scheduledTeacherIds = ($semester && $isEffectiveDay)
            ? Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->where('active', true)
                ->whereNotNull('teacher_id')
                ->distinct()
                ->pluck('teacher_id')
            : collect();

        $semesterScheduleIds = $semester
            ? Schedule::query()->where('semester_id', $semester->id)->where('active', true)->pluck('id')
            : collect();

        $presentTeacherCount = ($semester && $isEffectiveDay && $scheduledTeacherIds->isNotEmpty())
            ? TeacherJournal::query()
                ->where(function ($q) use ($semesterScheduleIds): void {
                    $q->whereIn('schedule_id', $semesterScheduleIds)
                        ->orWhereNull('schedule_id');
                })
                ->whereDate('date', $date->toDateString())
                ->whereIn('session_status', [TeacherJournal::SESSION_HELD, TeacherJournal::SESSION_REPLACED])
                ->whereNotNull('teacher_id')
                ->distinct('teacher_id')
                ->count('teacher_id')
            : 0;

        $studentAgg = DB::table('attendance_records as r')
            ->join('daily_attendances as d', 'd.id', '=', 'r.daily_attendance_id')
            ->whereDate('d.date', $date->toDateString())
            ->selectRaw("
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN r.status = 'H' THEN 1 ELSE 0 END), 0) as hadir,
                COALESCE(SUM(CASE WHEN r.status = 'I' THEN 1 ELSE 0 END), 0) as izin,
                COALESCE(SUM(CASE WHEN r.status = 'S' THEN 1 ELSE 0 END), 0) as sakit,
                COALESCE(SUM(CASE WHEN r.status = 'A' THEN 1 ELSE 0 END), 0) as alpa,
                COALESCE(SUM(CASE WHEN r.status = 'D' THEN 1 ELSE 0 END), 0) as dispensasi
            ")
            ->first();

        $totalStudentRecords = (int) ($studentAgg->total ?? 0);
        $hadirCount = (int) ($studentAgg->hadir ?? 0);

        $daySchedules = ($semester && $isEffectiveDay)
            ? Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->where('active', true)
                ->with(['classGroup', 'subject', 'teacher'])
                ->orderBy('period_start')
                ->get()
            : collect();

        $dayScheduleIds = $daySchedules->pluck('id');

        $existingJournalScheduleIds = $dayScheduleIds->isNotEmpty()
            ? TeacherJournal::query()
                ->whereDate('date', $date->toDateString())
                ->whereIn('schedule_id', $dayScheduleIds)
                ->pluck('schedule_id')
            : collect();

        $completedJournalCount = $dayScheduleIds->isNotEmpty()
            ? TeacherJournal::query()
                ->whereDate('date', $date->toDateString())
                ->whereIn('schedule_id', $dayScheduleIds)
                ->whereIn('status', [TeacherJournal::STATUS_SIGNED, TeacherJournal::STATUS_VALIDATED])
                ->count()
            : 0;

        $unfilledJournals = $daySchedules
            ->reject(fn (Schedule $s) => $existingJournalScheduleIds->contains($s->id))
            ->values();

        return [
            'date' => $date->toDateString(),
            'semester' => $semester,
            'is_effective_day' => $isEffectiveDay,
            'holiday' => $holiday,
            'kpi_teacher_attendance' => [
                'present' => $presentTeacherCount,
                'scheduled' => $scheduledTeacherIds->count(),
                'percentage' => $scheduledTeacherIds->count() > 0
                    ? round($presentTeacherCount / $scheduledTeacherIds->count() * 100, 1)
                    : null,
            ],
            'kpi_student_attendance' => [
                'hadir' => $hadirCount,
                'izin' => (int) ($studentAgg->izin ?? 0),
                'sakit' => (int) ($studentAgg->sakit ?? 0),
                'alpa' => (int) ($studentAgg->alpa ?? 0),
                'dispensasi' => (int) ($studentAgg->dispensasi ?? 0),
                'total' => $totalStudentRecords,
                'percentage' => $totalStudentRecords > 0
                    ? round($hadirCount / $totalStudentRecords * 100, 1)
                    : null,
            ],
            'kpi_teacher_availability' => [
                'assigned' => $assignedSchedules,
                'total' => $totalActiveSchedules,
                'percentage' => $totalActiveSchedules > 0
                    ? round($assignedSchedules / $totalActiveSchedules * 100, 1)
                    : null,
            ],
            'kpi_journal_execution' => [
                'completed' => $completedJournalCount,
                'scheduled' => $daySchedules->count(),
                'percentage' => $daySchedules->count() > 0
                    ? round($completedJournalCount / $daySchedules->count() * 100, 1)
                    : null,
            ],
            'schedules_without_teacher' => $schedulesWithoutTeacher,
            'unfilled_journals' => $unfilledJournals,
        ];
    }
}
