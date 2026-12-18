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
use Database\Seeders\DemoScenarioSeeder;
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

    public function test_demo_scenario_seeder_populates_idempotent_admin_master_data(): void
    {
        $this->seed(DemoScenarioSeeder::class);
        $firstCounts = [
            'teachers' => Teacher::count(),
            'class_groups' => ClassGroup::count(),
            'subjects' => Subject::count(),
            'schedules' => Schedule::count(),
        ];

        // Seeder aman dijalankan ulang tanpa duplikasi atau bentrok jadwal
        $this->seed(DemoScenarioSeeder::class);

        $this->assertSame($firstCounts, [
            'teachers' => Teacher::count(),
            'class_groups' => ClassGroup::count(),
            'subjects' => Subject::count(),
            'schedules' => Schedule::count(),
        ]);
        $this->assertSame(12, $firstCounts['teachers']);
        $this->assertSame(13, $firstCounts['class_groups']);
        $this->assertGreaterThanOrEqual(25, $firstCounts['subjects']);
        $this->assertGreaterThanOrEqual(65, $firstCounts['schedules']);

        // Skenario tersedia: guru tanpa akun, guru nonaktif, rombel tanpa wali, perwalian pengganti, & jadwal tanpa guru
        $this->assertDatabaseHas('teachers', ['email' => 'rizky.master@smkn4.sch.id', 'user_id' => null]);
        $this->assertDatabaseHas('users', ['email' => 'agus@smkn4.sch.id', 'is_active' => false]);
        $this->assertDatabaseHas('class_groups', ['name' => 'X DKV 1', 'homeroom_teacher_id' => null]);
        $this->assertGreaterThanOrEqual(1, Schedule::whereNotNull('replaces_schedule_id')->count());
        $this->assertGreaterThanOrEqual(2, Schedule::whereNull('teacher_id')->count());
    }

    public function test_admin_can_reset_user_password_while_other_roles_are_forbidden(): void
    {
        app(RoleSyncService::class)->ensureRolesExist();

        $admin = User::factory()->create(['name' => 'Admin Utama']);
        $admin->assignRole(RoleSyncService::ROLE_ADMIN);

        $waka = User::factory()->create(['name' => 'Waka']);
        $waka->assignRole(RoleSyncService::ROLE_WAKA_KURIKULUM);

        $kepsek = User::factory()->create(['name' => 'Kepsek']);
        $kepsek->assignRole(RoleSyncService::ROLE_KEPSEK);

        $guruUser = User::factory()->create([
            'name' => 'Guru Lupa Sandi',
            'email' => 'lupa@smkn4.sch.id',
            'password' => bcrypt('sandi-lama'),
            'is_active' => true,
        ]);
        Teacher::create([
            'user_id' => $guruUser->id,
            'employee_no' => '199001012020011001',
            'name' => 'Guru Lupa Sandi',
            'active' => true,
        ]);

        // Non-admin tidak berhak mereset sandi
        foreach ([$waka, $kepsek, $guruUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)->post("/admin/users/{$guruUser->id}/reset-password", [
                'new_password' => 'SandiBaru123',
                'new_password_confirmation' => 'SandiBaru123',
            ])->assertForbidden();
        }

        // Pencarian akun oleh Admin menemukan guru
        $this->actingAs($admin)->get('/admin/users?q=199001012020011001')
            ->assertOk()
            ->assertSee('Guru Lupa Sandi')
            ->assertSee('Reset Sandi');

        // Validasi menolak konfirmasi tidak cocok
        $this->actingAs($admin)->post("/admin/users/{$guruUser->id}/reset-password", [
            'reset_user_id' => $guruUser->id,
            'new_password' => 'SandiBaru123',
            'new_password_confirmation' => 'Beda123',
        ])->assertSessionHasErrors('new_password');

        // Admin mereset kata sandi guru
        $this->actingAs($admin)->post("/admin/users/{$guruUser->id}/reset-password", [
            'reset_user_id' => $guruUser->id,
            'new_password' => 'SandiBaru#2026',
            'new_password_confirmation' => 'SandiBaru#2026',
        ])->assertRedirect()->assertSessionHas('success');

        auth()->logout();

        // Sandi lama ditolak, sandi baru berhasil login
        $this->post('/login', ['email' => 'lupa@smkn4.sch.id', 'password' => 'sandi-lama'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'lupa@smkn4.sch.id', 'password' => 'SandiBaru#2026'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($guruUser->fresh());

        // Activity log mencatat reset tanpa menyimpan kata sandi plaintext
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => User::class,
            'subject_id' => $guruUser->id,
            'causer_id' => $admin->id,
        ]);
        $log = \Spatie\Activitylog\Models\Activity::query()
            ->where('subject_id', $guruUser->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertStringContainsString('mereset kata sandi', $log->description);
        $this->assertStringNotContainsString('SandiBaru#2026', $log->description);
    }

    public function test_admin_account_cannot_be_linked_to_teacher_profile_or_gain_guru_role(): void
    {
        $this->seed(DemoScenarioSeeder::class);

        $admin = User::where('email', 'admin@smkn4.sch.id')->firstOrFail();
        $unlinkedTeacher = Teacher::create([
            'employee_no' => '199001012026011099',
            'name' => 'Guru Belum Terhubung, S.Pd',
            'active' => true,
        ]);

        // 1. Halaman admin.teachers tidak menampilkan akun admin pada daftar akun tersedia
        $this->actingAs($admin)
            ->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertViewHas('availableUsers', fn ($users) => ! $users->contains('id', $admin->id));

        // 2. TeacherController::store menolak user_id milik admin
        $this->actingAs($admin)
            ->post(route('admin.teachers.store'), [
                'employee_no' => '199001012026011100',
                'name' => 'Guru Percobaan',
                'user_id' => $admin->id,
                'active' => 1,
            ])
            ->assertSessionHasErrors('user_id');
        $this->assertDatabaseMissing('teachers', ['employee_no' => '199001012026011100']);

        // 3. TeacherController::update menolak menghubungkan guru yang ada ke akun admin
        $this->actingAs($admin)
            ->put(route('admin.teachers.update', $unlinkedTeacher), [
                'employee_no' => $unlinkedTeacher->employee_no,
                'name' => $unlinkedTeacher->name,
                'user_id' => $admin->id,
                'active' => 1,
            ])
            ->assertSessionHasErrors('user_id');
        $this->assertNull($unlinkedTeacher->fresh()->user_id);

        // 4. UserController::store menolak kombinasi peran manual admin + profil guru
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Akun Campuran Terlarang',
                'email' => 'campuran@smkn4.sch.id',
                'password' => 'Secret#123',
                'teacher_id' => $unlinkedTeacher->id,
                'manual_roles' => ['admin'],
            ])
            ->assertSessionHasErrors('manual_roles');
        $this->assertDatabaseMissing('users', ['email' => 'campuran@smkn4.sch.id']);

        // 5. UserController::update menolak penambahan peran admin ke akun yang terhubung ke guru
        $guruUser = User::where('email', 'budi@smkn4.sch.id')->firstOrFail();
        $this->actingAs($admin)
            ->put(route('admin.users.update', $guruUser), [
                'name' => $guruUser->name,
                'email' => $guruUser->email,
                'manual_roles' => ['admin'],
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('manual_roles');
        $this->assertFalse($guruUser->fresh()->hasRole('admin'));

        // 6. RoleSyncService tidak pernah memberi peran guru pada akun admin meski ada tautan historis di DB
        $admin->assignRole('guru');
        app(RoleSyncService::class)->syncUserAutoRoles($admin);
        $this->assertFalse($admin->fresh()->hasRole('guru'));
        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_self_service_password_change_login_throttling_and_admin_edit_restore(): void
    {
        $this->seed(DemoScenarioSeeder::class);
        $admin = User::where('email', 'admin@smkn4.sch.id')->firstOrFail();
        $budi = User::where('email', 'budi@smkn4.sch.id')->firstOrFail();

        // T104: Ubah kata sandi mandiri
        $this->actingAs($budi)->put('/profile/password', [
            'current_password' => 'salah',
            'password' => 'BudiBaru#2026',
            'password_confirmation' => 'BudiBaru#2026',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($budi)->put('/profile/password', [
            'current_password' => 'password',
            'password' => 'BudiBaru#2026',
            'password_confirmation' => 'BudiBaru#2026',
        ])->assertSessionHas('success');

        auth()->logout();
        $this->post('/login', ['email' => 'budi@smkn4.sch.id', 'password' => 'BudiBaru#2026'])
            ->assertRedirect(route('dashboard'));
        auth()->logout();

        // Rate limiter pada login (5 percobaan gagal -> ke-6 ditahan)
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'throttle@smkn4.sch.id', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $throttled = $this->post('/login', ['email' => 'throttle@smkn4.sch.id', 'password' => 'wrong']);
        $throttled->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));

        // T201-T203: Admin edit penuh & restore soft-deleted Rombel & Mapel
        $cg = ClassGroup::firstOrFail();
        $this->actingAs($admin)->put("/admin/class-groups/{$cg->id}", [
            'name' => $cg->name . ' Revisi',
            'grade' => $cg->grade,
            'program_id' => $cg->program_id,
            'active_submitted' => '1',
            'active' => '1',
        ])->assertRedirect();
        $this->assertStringEndsWith('Revisi', $cg->fresh()->name);

        $this->actingAs($admin)->delete("/admin/class-groups/{$cg->id}")->assertRedirect();
        $this->assertSoftDeleted('class_groups', ['id' => $cg->id]);
        $this->actingAs($admin)->post("/admin/class-groups/{$cg->id}/restore")->assertRedirect();
        $this->assertNull($cg->fresh()->deleted_at);

        $sub = Subject::firstOrFail();
        $this->actingAs($admin)->put("/admin/subjects/{$sub->id}", [
            'name' => $sub->name . ' Terpadu',
            'program_id' => $sub->program_id,
            'group_type' => $sub->group_type,
            'grade' => $sub->grade,
        ])->assertRedirect();
        $this->assertStringEndsWith('Terpadu', $sub->fresh()->name);
    }
}
