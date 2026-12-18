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
use App\Models\User;
use App\Services\DashboardKpiService;
use App\Services\ExcelImportService;
use App\Services\RoleSyncService;
use App\Services\ScheduleConflictService;
use App\Services\TeacherJournalService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PerwalianTest extends TestCase
{
    use RefreshDatabase;

    public function test_occurs_on_handles_biweekly_anchor_holiday_and_perwalian_replacement(): void
    {
        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-25', 'is_current' => true]);
        $sem = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'starts_on' => '2026-07-13', 'ends_on' => '2026-12-23', 'is_current' => true]);
        $prog = Program::create(['code' => 'TM', 'name' => 'Teknik Mesin', 'active' => true]);
        $wali = Teacher::create(['employee_no' => 'W1', 'name' => 'Guru Wali', 'active' => true]);
        $guruMapel = Teacher::create(['employee_no' => 'M1', 'name' => 'Guru Mapel', 'active' => true]);
        $cg = ClassGroup::create([
            'program_id' => $prog->id,
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $wali->id,
            'name' => 'X TM 1',
            'grade' => 10,
            'active' => true,
        ]);
        $subMapel = Subject::create(['program_id' => $prog->id, 'name' => 'Mekanika', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);
        $subPerwalian = Subject::create(['program_id' => null, 'name' => 'Perwalian', 'group_type' => 'pembinaan', 'grade' => 10, 'active' => true]);

        $pelajaran = Schedule::create([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $subMapel->id,
            'teacher_id' => $guruMapel->id,
            'kind' => Schedule::KIND_PELAJARAN,
            'recurrence_weeks' => 1,
            'day_of_week' => 1,
            'period_start' => 1,
            'period_end' => 2,
            'starts_at' => '07:00:00',
            'ends_at' => '08:30:00',
            'active' => true,
        ]);

        // Perwalian pengganti pada pekan ganjil (acuan awal semester 2026-07-13)
        $perwalian = Schedule::create([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $subPerwalian->id,
            'teacher_id' => $wali->id,
            'kind' => Schedule::KIND_PERWALIAN,
            'recurrence_weeks' => 2,
            'anchor_date' => null, // dianggap pekan pertama semester (2026-07-13)
            'replaces_schedule_id' => $pelajaran->id,
            'day_of_week' => 1,
            'period_start' => 1,
            'period_end' => 2,
            'starts_at' => '07:00:00',
            'ends_at' => '08:30:00',
            'active' => true,
        ]);

        // Pekan 1 (2026-07-13): Perwalian aktif, Pelajaran tergantikan (false)
        $this->assertTrue($perwalian->occursOn(Carbon::parse('2026-07-13')));
        $this->assertFalse($pelajaran->fresh()->occursOn(Carbon::parse('2026-07-13')));

        // Pekan 2 (2026-07-20): Perwalian libur pekan (false), Pelajaran berjalan normal (true)
        $this->assertFalse($perwalian->occursOn(Carbon::parse('2026-07-20')));
        $this->assertTrue($pelajaran->fresh()->occursOn(Carbon::parse('2026-07-20')));

        // Pekan 3 (2026-07-27) dijadikan hari libur -> Keduanya dilewati (false)
        Holiday::create(['semester_id' => $sem->id, 'date' => '2026-07-27', 'type' => 'libur', 'note' => 'Libur Khusus']);
        $this->assertFalse($perwalian->occursOn(Carbon::parse('2026-07-27')));
        $this->assertFalse($pelajaran->fresh()->occursOn(Carbon::parse('2026-07-27')));

        // Pekan 4 (2026-08-03): tidak digeser, kembali normal sesuai pola pekan genap
        $this->assertFalse($perwalian->occursOn(Carbon::parse('2026-08-03')));
        $this->assertTrue($pelajaran->fresh()->occursOn(Carbon::parse('2026-08-03')));
    }

    public function test_week_aware_conflicts_and_perwalian_validations(): void
    {
        app(RoleSyncService::class)->ensureRolesExist();

        $user = User::factory()->create();
        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-25', 'is_current' => true]);
        $sem = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'starts_on' => '2026-07-13', 'ends_on' => '2026-12-23', 'is_current' => true]);
        $prog = Program::create(['code' => 'RPL', 'name' => 'RPL', 'active' => true]);
        $wali = Teacher::create(['employee_no' => 'W2', 'name' => 'Wali RPL', 'user_id' => $user->id, 'active' => true]);
        $lain = Teacher::create(['employee_no' => 'L2', 'name' => 'Guru Lain', 'active' => true]);

        // Penetapan guru wali tidak mengubah peran RBAC (tetap hanya guru)
        $cg = ClassGroup::create([
            'program_id' => $prog->id,
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $wali->id,
            'name' => 'X RPL 1',
            'grade' => 10,
            'active' => true,
        ]);
        $this->assertSame(['guru'], $user->fresh()->getRoleNames()->values()->all());

        $subMapel = Subject::create(['program_id' => $prog->id, 'name' => 'Pemrograman', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);
        $subPerwalian = Subject::create(['program_id' => null, 'name' => 'Perwalian', 'group_type' => 'pembinaan', 'grade' => 10, 'active' => true]);

        $pelajaran = Schedule::create([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $subMapel->id,
            'teacher_id' => $lain->id,
            'kind' => Schedule::KIND_PELAJARAN,
            'recurrence_weeks' => 1,
            'day_of_week' => 2,
            'period_start' => 1,
            'period_end' => 2,
            'starts_at' => '07:00:00',
            'ends_at' => '08:30:00',
            'active' => true,
        ]);

        $conflict = app(ScheduleConflictService::class);

        // Perwalian dengan guru bukan wali ditolak
        $resWrongTeacher = $conflict->check([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $subPerwalian->id,
            'teacher_id' => $lain->id,
            'kind' => Schedule::KIND_PERWALIAN,
            'recurrence_weeks' => 2,
            'anchor_date' => '2026-07-13',
            'replaces_schedule_id' => $pelajaran->id,
            'day_of_week' => 2,
            'period_start' => 1,
            'period_end' => 2,
            'starts_at' => '07:00',
            'ends_at' => '08:30',
        ]);
        $this->assertNotEmpty($resWrongTeacher['errors']);

        // Perwalian dengan rentang jam tidak sama persis dengan pelajaran yang digantikan ditolak
        $resMismatchPeriod = $conflict->check([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $subPerwalian->id,
            'teacher_id' => $wali->id,
            'kind' => Schedule::KIND_PERWALIAN,
            'recurrence_weeks' => 2,
            'anchor_date' => '2026-07-13',
            'replaces_schedule_id' => $pelajaran->id,
            'day_of_week' => 2,
            'period_start' => 1,
            'period_end' => 3,
            'starts_at' => '07:00',
            'ends_at' => '09:15',
        ]);
        $this->assertNotEmpty($resMismatchPeriod['errors']);

        // Perwalian pengganti yang sah lolos (pasangan pengganti dikecualikan dari bentrok)
        $resValid = $conflict->check([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $subPerwalian->id,
            'teacher_id' => $wali->id,
            'kind' => Schedule::KIND_PERWALIAN,
            'recurrence_weeks' => 2,
            'anchor_date' => '2026-07-13',
            'replaces_schedule_id' => $pelajaran->id,
            'day_of_week' => 2,
            'period_start' => 1,
            'period_end' => 2,
            'starts_at' => '07:00',
            'ends_at' => '08:30',
        ]);
        $this->assertSame([], $resValid['errors']);

        // Dua jadwal 2-mingguan pada pekan berbeda (Selasa jam 4-5) TIDAK bentrok
        Schedule::create([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $subPerwalian->id,
            'teacher_id' => $wali->id,
            'kind' => Schedule::KIND_PERWALIAN,
            'recurrence_weeks' => 2,
            'anchor_date' => '2026-07-13',
            'day_of_week' => 2,
            'period_start' => 4,
            'period_end' => 5,
            'starts_at' => '09:30:00',
            'ends_at' => '11:00:00',
            'active' => true,
        ]);

        $resAltWeek = $conflict->check([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $subPerwalian->id,
            'teacher_id' => $wali->id,
            'kind' => Schedule::KIND_PERWALIAN,
            'recurrence_weeks' => 2,
            'anchor_date' => '2026-07-20',
            'day_of_week' => 2,
            'period_start' => 4,
            'period_end' => 5,
            'starts_at' => '09:30',
            'ends_at' => '11:00',
        ]);
        $this->assertSame([], $resAltWeek['errors']);
    }

    public function test_kpi_and_monitoring_exclude_perwalian_and_replaced_lessons(): void
    {
        app(RoleSyncService::class)->ensureRolesExist();

        $waliUser = User::factory()->create();
        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-25', 'is_current' => true]);
        $sem = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'starts_on' => '2026-07-13', 'ends_on' => '2026-12-23', 'is_current' => true]);
        $prog = Program::create(['code' => 'TM', 'name' => 'Teknik Mesin', 'active' => true]);
        $wali = Teacher::create(['employee_no' => 'W3', 'name' => 'Guru Wali', 'user_id' => $waliUser->id, 'active' => true]);
        $guruMapel = Teacher::create(['employee_no' => 'M3', 'name' => 'Guru Pelajaran', 'active' => true]);
        $cg = ClassGroup::create([
            'program_id' => $prog->id,
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $wali->id,
            'name' => 'X TM 1',
            'grade' => 10,
            'active' => true,
        ]);
        $subMapel = Subject::create(['program_id' => $prog->id, 'name' => 'Gambar', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);
        $subPerwalian = Subject::create(['program_id' => null, 'name' => 'Perwalian', 'group_type' => 'pembinaan', 'grade' => 10, 'active' => true]);

        $pelajaran = Schedule::create([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $subMapel->id,
            'teacher_id' => $guruMapel->id,
            'kind' => Schedule::KIND_PELAJARAN,
            'recurrence_weeks' => 1,
            'day_of_week' => 1,
            'period_start' => 1,
            'period_end' => 2,
            'starts_at' => '07:00:00',
            'ends_at' => '08:30:00',
            'active' => true,
        ]);

        $perwalian = Schedule::create([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $subPerwalian->id,
            'teacher_id' => $wali->id,
            'kind' => Schedule::KIND_PERWALIAN,
            'recurrence_weeks' => 2,
            'anchor_date' => '2026-07-13',
            'replaces_schedule_id' => $pelajaran->id,
            'day_of_week' => 1,
            'period_start' => 1,
            'period_end' => 2,
            'starts_at' => '07:00:00',
            'ends_at' => '08:30:00',
            'active' => true,
        ]);

        // Guru pelajaran tidak bisa mengisi jurnal pada pekan perwalian pengganti
        $journalService = app(TeacherJournalService::class);
        try {
            $journalService->saveForSchedule($pelajaran, Carbon::parse('2026-07-13'), [
                'session_status' => 'held',
                'topic' => 'Coba isi saat digantikan',
                'activity' => 'Tidak seharusnya bisa',
            ], User::factory()->create());
            $this->fail('Expected ValidationException when creating journal for replaced pelajaran');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('date', $e->errors());
        }

        // Wali mengisi jurnal perwalian pada 2026-07-13 -> masuk teacher_journals dengan kind = perwalian
        $perwalianJournal = $journalService->saveForSchedule($perwalian, Carbon::parse('2026-07-13'), [
            'session_status' => 'held',
            'topic' => 'Pembinaan Awal Semester',
            'activity' => 'Penetapan tata tertib kelas',
        ], $waliUser);
        $this->assertSame(TeacherJournal::KIND_PERWALIAN, $perwalianJournal->kind);

        // KPI harian 2026-07-13 (pekan perwalian): pelajaran terganti tidak dihitung target, perwalian tidak masuk KPI 1-4
        $kpiService = app(DashboardKpiService::class);
        $kpiWeek1 = $kpiService->forDate(Carbon::parse('2026-07-13'), $sem);
        $this->assertSame(0, $kpiWeek1['kpi_journal_filled']['scheduled']);
        $this->assertSame(0, $kpiWeek1['journal_summary']['total']);

        // Rentang 2 minggu (2026-07-13..2026-07-24): guruMapel hanya punya 1 target pelajaran (pekan 2: 2026-07-20)
        $perf = $kpiService->teacherPerformance(Carbon::parse('2026-07-13'), Carbon::parse('2026-07-24'), $sem);
        $guruMapelPerf = $perf->first(fn ($r) => $r['teacher']->id === $guruMapel->id);
        $this->assertNotNull($guruMapelPerf);
        $this->assertSame(1, $guruMapelPerf['expected']);
        // Guru wali tidak muncul sebagai target pelajaran
        $this->assertNull($perf->first(fn ($r) => $r['teacher']->id === $wali->id));
    }

    public function test_excel_import_backward_compat_and_new_perwalian_columns(): void
    {
        $admin = User::factory()->create();
        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-25', 'is_current' => true]);
        $sem = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'starts_on' => '2026-07-13', 'ends_on' => '2026-12-23', 'is_current' => true]);
        $prog = Program::create(['code' => 'TM', 'name' => 'Teknik Mesin', 'active' => true]);
        $wali = Teacher::create(['employee_no' => '198501', 'name' => 'Wali Satu', 'active' => true]);
        Subject::create(['program_id' => $prog->id, 'name' => 'Gambar Teknik', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);
        Subject::create(['program_id' => null, 'name' => 'Perwalian', 'group_type' => 'pembinaan', 'grade' => 10, 'active' => true]);

        $importService = app(ExcelImportService::class);

        // 1. Upload file lama class_groups (tanpa homeroom_employee_no) harus tetap valid
        $ssOldCg = new Spreadsheet();
        $ssOldCg->getActiveSheet()->fromArray([
            ['academic_year', 'program_code', 'name', 'grade', 'active'],
            ['2026/2027', 'TM', 'X TM 1', '10', '1'],
        ]);
        $tmpCgOld = tempnam(sys_get_temp_dir(), 'cg_old_') . '.xlsx';
        (new Xlsx($ssOldCg))->save($tmpCgOld);
        $batchCgOld = $importService->createPreviewBatch(
            new UploadedFile($tmpCgOld, 'cg_old.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            'class_groups',
            $admin
        );
        $this->assertSame(1, $batchCgOld->valid_rows);
        $importService->confirmBatch($batchCgOld, $admin);
        @unlink($tmpCgOld);

        // 2. Upload file baru class_groups dengan homeroom_employee_no
        $ssNewCg = new Spreadsheet();
        $ssNewCg->getActiveSheet()->fromArray([
            ['academic_year', 'program_code', 'name', 'grade', 'active', 'homeroom_employee_no'],
            ['2026/2027', 'TM', 'X TM 1', '10', '1', '198501'],
        ]);
        $tmpCgNew = tempnam(sys_get_temp_dir(), 'cg_new_') . '.xlsx';
        (new Xlsx($ssNewCg))->save($tmpCgNew);
        $batchCgNew = $importService->createPreviewBatch(
            new UploadedFile($tmpCgNew, 'cg_new.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            'class_groups',
            $admin
        );
        $this->assertSame(1, $batchCgNew->valid_rows);
        $importService->confirmBatch($batchCgNew, $admin);
        @unlink($tmpCgNew);

        $this->assertDatabaseHas('class_groups', [
            'name' => 'X TM 1',
            'homeroom_teacher_id' => $wali->id,
        ]);

        // 3. Upload schedules berisi pelajaran reguler + perwalian pengganti lewat replaces_key
        $ssSch = new Spreadsheet();
        $ssSch->getActiveSheet()->fromArray([
            ['academic_year', 'semester_name', 'class_group_name', 'subject_name', 'program_code', 'teacher_employee_no', 'day_of_week', 'period_start', 'period_end', 'starts_at', 'ends_at', 'room', 'active', 'kind', 'recurrence_weeks', 'anchor_date', 'replaces_key'],
            ['2026/2027', 'Ganjil', 'X TM 1', 'Gambar Teknik', 'TM', '198501', '1', '1', '2', '07:00', '08:30', 'Bengkel 1', '1', 'pelajaran', '1', '', ''],
            ['2026/2027', 'Ganjil', 'X TM 1', 'Perwalian', '', '198501', '1', '1', '2', '07:00', '08:30', 'Bengkel 1', '1', 'perwalian', '2', '2026-07-13', 'X TM 1|1|1'],
        ]);
        $tmpSch = tempnam(sys_get_temp_dir(), 'sch_') . '.xlsx';
        (new Xlsx($ssSch))->save($tmpSch);
        $batchSch = $importService->createPreviewBatch(
            new UploadedFile($tmpSch, 'sch.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            'schedules',
            $admin
        );
        $this->assertSame(2, $batchSch->valid_rows, $batchSch->rows->pluck('error_message')->implode('; '));
        $importService->confirmBatch($batchSch, $admin);
        @unlink($tmpSch);

        $pelajaran = Schedule::where('kind', Schedule::KIND_PELAJARAN)->firstOrFail();
        $this->assertDatabaseHas('schedules', [
            'kind' => Schedule::KIND_PERWALIAN,
            'recurrence_weeks' => 2,
            'replaces_schedule_id' => $pelajaran->id,
        ]);
    }
}
