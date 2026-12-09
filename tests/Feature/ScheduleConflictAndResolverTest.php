<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Holiday;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Services\ResponsibleTeacherResolver;
use App\Services\ScheduleConflictService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ScheduleConflictAndResolverTest extends TestCase
{
    use RefreshDatabase;

    private function seedAcademicSetup(): array
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'starts_on' => '2026-07-13',
            'ends_on' => '2027-06-25',
            'is_current' => true,
        ]);
        $semester = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'Ganjil',
            'starts_on' => '2026-07-13',
            'ends_on' => '2026-12-23',
            'is_current' => true,
        ]);
        $program = Program::create(['code' => 'TM', 'name' => 'Teknik Mesin', 'active' => true]);
        $t1 = Teacher::create(['employee_no' => 'T1', 'name' => 'Guru 1', 'active' => true]);
        $t2 = Teacher::create(['employee_no' => 'T2', 'name' => 'Guru 2', 'active' => true]);
        $t3 = Teacher::create(['employee_no' => 'T3', 'name' => 'Wali Kelas', 'active' => true]);

        $cg1 = ClassGroup::create([
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $t3->id,
            'name' => 'X TM 1',
            'grade' => 10,
            'active' => true,
        ]);
        $cg2 = ClassGroup::create([
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => null,
            'name' => 'X TM 2',
            'grade' => 10,
            'active' => true,
        ]);
        $sub = Subject::create([
            'program_id' => $program->id,
            'name' => 'Gambar Teknik',
            'group_type' => 'kejuruan',
            'grade' => 10,
            'active' => true,
        ]);

        return compact('semester', 't1', 't2', 't3', 'cg1', 'cg2', 'sub');
    }

    public function test_schedule_conflict_rejects_class_and_teacher_overlap_but_warns_on_room(): void
    {
        $ctx = $this->seedAcademicSetup();
        $service = app(ScheduleConflictService::class);

        Schedule::create([
            'semester_id' => $ctx['semester']->id,
            'class_group_id' => $ctx['cg1']->id,
            'subject_id' => $ctx['sub']->id,
            'teacher_id' => $ctx['t1']->id,
            'day_of_week' => 1,
            'period_start' => 1,
            'period_end' => 3,
            'starts_at' => '07:00:00',
            'ends_at' => '09:15:00',
            'room' => 'Bengkel A',
            'active' => true,
        ]);

        // Same room, different class and teacher -> allowed with warning
        $warnings = $service->validateOrFail([
            'semester_id' => $ctx['semester']->id,
            'class_group_id' => $ctx['cg2']->id,
            'teacher_id' => $ctx['t2']->id,
            'day_of_week' => 1,
            'period_start' => 2,
            'period_end' => 4,
            'starts_at' => '07:45:00',
            'ends_at' => '10:00:00',
            'room' => 'bengkel a',
            'active' => true,
        ]);
        $this->assertCount(1, $warnings);

        // Teacher overlap -> rejected
        $this->expectException(ValidationException::class);
        $service->validateOrFail([
            'semester_id' => $ctx['semester']->id,
            'class_group_id' => $ctx['cg2']->id,
            'teacher_id' => $ctx['t1']->id,
            'day_of_week' => 1,
            'period_start' => 3,
            'period_end' => 4,
            'starts_at' => '08:30:00',
            'ends_at' => '10:00:00',
            'room' => 'Ruang 2',
            'active' => true,
        ]);
    }

    public function test_responsible_teacher_resolver_handles_absent_replacement_homeroom_and_holidays(): void
    {
        $ctx = $this->seedAcademicSetup();
        $resolver = app(ResponsibleTeacherResolver::class);

        $firstBlock = Schedule::create([
            'semester_id' => $ctx['semester']->id,
            'class_group_id' => $ctx['cg1']->id,
            'subject_id' => $ctx['sub']->id,
            'teacher_id' => $ctx['t1']->id,
            'day_of_week' => 1,
            'period_start' => 1,
            'period_end' => 2,
            'starts_at' => '07:00:00',
            'ends_at' => '08:30:00',
            'active' => true,
        ]);

        $secondBlock = Schedule::create([
            'semester_id' => $ctx['semester']->id,
            'class_group_id' => $ctx['cg1']->id,
            'subject_id' => $ctx['sub']->id,
            'teacher_id' => $ctx['t2']->id,
            'day_of_week' => 1,
            'period_start' => 3,
            'period_end' => 4,
            'starts_at' => '08:30:00',
            'ends_at' => '10:00:00',
            'active' => true,
        ]);

        $monday = Carbon::parse('2026-07-20'); // Monday

        // Normal: period 1 teacher
        $res1 = $resolver->resolve($ctx['cg1'], $monday, $ctx['semester']);
        $this->assertTrue($res1['is_effective_day']);
        $this->assertSame($ctx['t1']->id, $res1['teacher']->id);
        $this->assertSame('first_period', $res1['source']);

        // Period 1 teacher absent -> moves to period 2 teacher
        TeacherJournal::create([
            'schedule_id' => $firstBlock->id,
            'class_group_id' => $ctx['cg1']->id,
            'subject_id' => $ctx['sub']->id,
            'teacher_id' => $ctx['t1']->id,
            'date' => $monday->toDateString(),
            'period_start' => 1,
            'period_end' => 2,
            'starts_at' => '07:00:00',
            'ends_at' => '08:30:00',
            'session_status' => TeacherJournal::SESSION_TEACHER_ABSENT,
            'absence_reason' => 'sakit',
            'status' => TeacherJournal::STATUS_SIGNED,
        ]);

        $res2 = $resolver->resolve($ctx['cg1'], $monday, $ctx['semester']);
        $this->assertSame($ctx['t2']->id, $res2['teacher']->id);
        $this->assertSame('next_period', $res2['source']);

        // Period 2 also absent -> falls back to homeroom teacher
        TeacherJournal::create([
            'schedule_id' => $secondBlock->id,
            'class_group_id' => $ctx['cg1']->id,
            'subject_id' => $ctx['sub']->id,
            'teacher_id' => $ctx['t2']->id,
            'date' => $monday->toDateString(),
            'period_start' => 3,
            'period_end' => 4,
            'starts_at' => '08:30:00',
            'ends_at' => '10:00:00',
            'session_status' => TeacherJournal::SESSION_TEACHER_ABSENT,
            'absence_reason' => 'izin',
            'status' => TeacherJournal::STATUS_SIGNED,
        ]);

        $res3 = $resolver->resolve($ctx['cg1'], $monday, $ctx['semester']);
        $this->assertSame($ctx['t3']->id, $res3['teacher']->id);
        $this->assertSame('homeroom_fallback', $res3['source']);

        // Holiday -> not effective day
        Holiday::create([
            'semester_id' => $ctx['semester']->id,
            'date' => $monday->toDateString(),
            'type' => 'libur',
            'note' => 'Libur Khusus',
        ]);
        $resHoliday = $resolver->resolve($ctx['cg1'], $monday, $ctx['semester']);
        $this->assertFalse($resHoliday['is_effective_day']);
    }
}
