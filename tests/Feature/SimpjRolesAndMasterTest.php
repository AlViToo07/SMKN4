<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\RoleSyncService;
use App\Services\ScheduleConflictService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SimpjRolesAndMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_user_link_syncs_guru_role_automatically(): void
    {
        app(RoleSyncService::class)->ensureRolesExist();

        $user = User::factory()->create();
        $teacher = Teacher::create([
            'employee_no' => 'NIP-001',
            'name' => 'Guru Satu',
            'active' => true,
        ]);

        $this->assertFalse($user->fresh()->hasRole('guru'));

        $teacher->update(['user_id' => $user->id]);
        $this->assertTrue($user->fresh()->hasRole('guru'));

        $teacher->update(['user_id' => null]);
        $this->assertFalse($user->fresh()->hasRole('guru'));
    }

    public function test_subjects_with_null_program_id_enforce_uniqueness_via_program_key(): void
    {
        Subject::create([
            'program_id' => null,
            'name' => 'Matematika',
            'group_type' => 'umum',
            'grade' => 10,
            'active' => true,
        ]);

        $this->expectException(QueryException::class);

        Subject::create([
            'program_id' => null,
            'name' => 'Matematika',
            'group_type' => 'umum',
            'grade' => 10,
            'active' => true,
        ]);
    }

    public function test_schedule_conflict_rejects_class_and_teacher_overlap_but_warns_on_room(): void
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
        $cg1 = ClassGroup::create(['program_id' => $program->id, 'academic_year_id' => $year->id, 'name' => 'X TM 1', 'grade' => 10, 'active' => true]);
        $cg2 = ClassGroup::create(['program_id' => $program->id, 'academic_year_id' => $year->id, 'name' => 'X TM 2', 'grade' => 10, 'active' => true]);
        $sub = Subject::create(['program_id' => $program->id, 'name' => 'Gambar Teknik', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);

        $service = app(ScheduleConflictService::class);

        Schedule::create([
            'semester_id' => $semester->id,
            'class_group_id' => $cg1->id,
            'subject_id' => $sub->id,
            'teacher_id' => $t1->id,
            'day_of_week' => 1,
            'period_start' => 1,
            'period_end' => 3,
            'starts_at' => '07:00:00',
            'ends_at' => '09:15:00',
            'room' => 'Bengkel A',
            'active' => true,
        ]);

        $warnings = $service->validateOrFail([
            'semester_id' => $semester->id,
            'class_group_id' => $cg2->id,
            'teacher_id' => $t2->id,
            'day_of_week' => 1,
            'period_start' => 2,
            'period_end' => 4,
            'starts_at' => '07:45:00',
            'ends_at' => '10:00:00',
            'room' => 'bengkel a',
            'active' => true,
        ]);
        $this->assertCount(1, $warnings);

        $this->expectException(ValidationException::class);
        $service->validateOrFail([
            'semester_id' => $semester->id,
            'class_group_id' => $cg2->id,
            'teacher_id' => $t1->id,
            'day_of_week' => 1,
            'period_start' => 3,
            'period_end' => 4,
            'starts_at' => '08:30:00',
            'ends_at' => '10:00:00',
            'room' => 'Ruang 2',
            'active' => true,
        ]);
    }

    public function test_master_models_use_soft_delete(): void
    {
        $program = Program::create(['code' => 'AN', 'name' => 'Animasi', 'active' => true]);
        $program->delete();

        $this->assertSoftDeleted('programs', ['id' => $program->id]);
    }
}
