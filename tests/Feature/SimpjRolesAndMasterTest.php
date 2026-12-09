<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Program;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\RoleSyncService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimpjRolesAndMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_user_link_and_homeroom_assignment_sync_roles_automatically(): void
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
        $this->assertFalse($user->fresh()->hasRole('wali_kelas'));

        $program = Program::create(['code' => 'TM', 'name' => 'Teknik Mesin', 'active' => true]);
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'starts_on' => '2026-07-13',
            'ends_on' => '2027-06-25',
            'is_current' => true,
        ]);

        $classGroup = ClassGroup::create([
            'program_id' => $program->id,
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $teacher->id,
            'name' => 'X TM 1',
            'grade' => 10,
            'active' => true,
        ]);

        $this->assertTrue($user->fresh()->hasRole('wali_kelas'));

        $classGroup->update(['homeroom_teacher_id' => null]);
        $this->assertFalse($user->fresh()->hasRole('wali_kelas'));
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

    public function test_master_models_use_soft_delete(): void
    {
        $program = Program::create(['code' => 'AN', 'name' => 'Animasi', 'active' => true]);
        $program->delete();

        $this->assertSoftDeleted('programs', ['id' => $program->id]);
    }
}
