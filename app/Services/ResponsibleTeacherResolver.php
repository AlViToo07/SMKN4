<?php

namespace App\Services;

use App\Models\ClassGroup;
use App\Models\DailyAttendance;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Models\User;
use Carbon\CarbonInterface;

class ResponsibleTeacherResolver
{
    /**
     * Resolve the responsible teacher for a class group's daily attendance on a date.
     *
     * @return array{
     *   is_effective_day: bool,
     *   holiday: ?Holiday,
     *   teacher: ?Teacher,
     *   source: string
     * }
     */
    public function resolve(ClassGroup $classGroup, CarbonInterface $date, ?Semester $semester = null): array
    {
        if ($date->dayOfWeekIso > 5) {
            return [
                'is_effective_day' => false,
                'holiday' => null,
                'teacher' => null,
                'source' => 'weekend',
            ];
        }

        $semester ??= Semester::query()
            ->where('starts_on', '<=', $date->toDateString())
            ->where('ends_on', '>=', $date->toDateString())
            ->first()
            ?? Semester::current();

        if ($semester) {
            $holiday = Holiday::query()
                ->where('semester_id', $semester->id)
                ->whereDate('date', $date->toDateString())
                ->first();

            if ($holiday) {
                return [
                    'is_effective_day' => false,
                    'holiday' => $holiday,
                    'teacher' => null,
                    'source' => 'holiday',
                ];
            }
        }

        if ($semester) {
            $schedules = Schedule::query()
                ->where('semester_id', $semester->id)
                ->where('class_group_id', $classGroup->id)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->where('active', true)
                ->orderBy('period_start')
                ->with('teacher')
                ->get();

            $journalsBySchedule = TeacherJournal::query()
                ->whereIn('schedule_id', $schedules->pluck('id'))
                ->whereDate('date', $date->toDateString())
                ->with('teacher')
                ->get()
                ->keyBy('schedule_id');

            foreach ($schedules as $index => $schedule) {
                /** @var ?TeacherJournal $journal */
                $journal = $journalsBySchedule->get($schedule->id);

                if ($journal) {
                    if ($journal->session_status === TeacherJournal::SESSION_TEACHER_ABSENT) {
                        continue;
                    }

                    if ($journal->session_status === TeacherJournal::SESSION_REPLACED && $journal->teacher) {
                        return [
                            'is_effective_day' => true,
                            'holiday' => null,
                            'teacher' => $journal->teacher,
                            'source' => 'replacement_teacher',
                        ];
                    }

                    if ($journal->teacher) {
                        return [
                            'is_effective_day' => true,
                            'holiday' => null,
                            'teacher' => $journal->teacher,
                            'source' => $index === 0 ? 'first_period' : 'next_period',
                        ];
                    }
                }

                if ($schedule->teacher) {
                    return [
                        'is_effective_day' => true,
                        'holiday' => null,
                        'teacher' => $schedule->teacher,
                        'source' => $index === 0 ? 'first_period' : 'next_period',
                    ];
                }
            }
        }

        $homeroom = $classGroup->homeroomTeacher;

        return [
            'is_effective_day' => true,
            'holiday' => null,
            'teacher' => $homeroom,
            'source' => $homeroom ? 'homeroom_fallback' : 'unassigned',
        ];
    }

    public function overrideResponsibleTeacher(
        DailyAttendance $attendance,
        ?Teacher $teacher,
        User $actor,
        string $reason
    ): DailyAttendance {
        $oldTeacherId = $attendance->responsible_teacher_id;
        $attendance->responsible_teacher_id = $teacher?->id;
        $attendance->save();

        activity()
            ->causedBy($actor)
            ->performedOn($attendance)
            ->withProperties([
                'old_responsible_teacher_id' => $oldTeacherId,
                'new_responsible_teacher_id' => $teacher?->id,
                'reason' => $reason,
            ])
            ->log('Mengubah penanggung jawab absensi harian secara manual');

        return $attendance;
    }
}
