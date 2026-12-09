<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\ClassGroup;
use App\Models\DailyAttendance;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyAttendanceReview;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyAttendanceService
{
    public function __construct(
        private readonly ResponsibleTeacherResolver $resolver
    ) {
    }

    public function getOrCreateForDate(
        ClassGroup $classGroup,
        CarbonInterface $date,
        ?Semester $semester = null
    ): DailyAttendance {
        $existing = DailyAttendance::query()
            ->where('class_group_id', $classGroup->id)
            ->whereDate('date', $date->toDateString())
            ->first();

        if ($existing) {
            $this->ensureStudentRecordsExist($existing, $classGroup);
            return $existing;
        }

        $resolution = $this->resolver->resolve($classGroup, $date, $semester);
        if (! $resolution['is_effective_day']) {
            throw ValidationException::withMessages([
                'date' => 'Tanggal yang dipilih bukan hari efektif sekolah (akhir pekan atau hari libur/kegiatan).',
            ]);
        }

        return DB::transaction(function () use ($classGroup, $date, $resolution): DailyAttendance {
            $weekStart = $date->copy()->startOfWeek(CarbonInterface::MONDAY);
            $weekEnd = $weekStart->copy()->addDays(4);

            $weeklyReview = WeeklyAttendanceReview::query()->firstOrCreate(
                [
                    'class_group_id' => $classGroup->id,
                    'week_start' => $weekStart->toDateString(),
                ],
                [
                    'week_end' => $weekEnd->toDateString(),
                    'status' => WeeklyAttendanceReview::STATUS_PENDING,
                ]
            );

            $attendance = DailyAttendance::query()->create([
                'class_group_id' => $classGroup->id,
                'weekly_review_id' => $weeklyReview->id,
                'responsible_teacher_id' => $resolution['teacher']?->id,
                'date' => $date->toDateString(),
                'status' => DailyAttendance::STATUS_DRAFT,
            ]);

            $this->ensureStudentRecordsExist($attendance, $classGroup);

            return $attendance;
        });
    }

    public function ensureStudentRecordsExist(DailyAttendance $attendance, ClassGroup $classGroup): void
    {
        $existingStudentIds = $attendance->records()->pluck('student_id')->all();

        $missingStudents = Student::query()
            ->where('class_group_id', $classGroup->id)
            ->where('active', true)
            ->whereNotIn('id', $existingStudentIds)
            ->pluck('id');

        foreach ($missingStudents as $studentId) {
            AttendanceRecord::query()->create([
                'daily_attendance_id' => $attendance->id,
                'student_id' => $studentId,
                'status' => 'H',
            ]);
        }
    }

    /**
     * Save student attendance statuses while document is not final.
     *
     * @param  array<int, array{status:string, note?:string|null}>  $recordsByStudentId
     */
    public function saveRecords(
        DailyAttendance $attendance,
        array $recordsByStudentId,
        ?string $note,
        User $actor
    ): DailyAttendance {
        if (! $attendance->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Absensi harian sudah berstatus final. Ajukan permintaan koreksi terlebih dahulu.',
            ]);
        }

        return DB::transaction(function () use ($attendance, $recordsByStudentId, $note, $actor): DailyAttendance {
            $attendance->note = $note;
            $attendance->save();

            $allowedStatuses = array_keys(AttendanceRecord::STATUSES);

            foreach ($recordsByStudentId as $studentId => $payload) {
                $status = strtoupper((string) ($payload['status'] ?? 'H'));
                if (! in_array($status, $allowedStatuses, true)) {
                    throw ValidationException::withMessages([
                        "records.{$studentId}" => "Status absensi tidak valid: {$status}",
                    ]);
                }

                $record = AttendanceRecord::query()->firstOrNew([
                    'daily_attendance_id' => $attendance->id,
                    'student_id' => (int) $studentId,
                ]);
                $record->status = $status;
                $record->note = $payload['note'] ?? null;
                $record->save();
            }

            activity()
                ->causedBy($actor)
                ->performedOn($attendance)
                ->log('Memperbarui daftar hadir siswa');

            return $attendance->fresh(['records.student', 'responsibleTeacher', 'classGroup']);
        });
    }
}
