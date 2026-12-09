<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AttendanceRecord;
use App\Models\ClassGroup;
use App\Models\DailyAttendance;
use App\Models\ImportBatch;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Models\User;
use App\Services\DashboardKpiService;
use App\Services\ExcelImportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DashboardKpiAndExcelImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_kpis_follow_erd_v2_definitions(): void
    {
        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-25', 'is_current' => true]);
        $sem = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'starts_on' => '2026-07-13', 'ends_on' => '2026-12-23', 'is_current' => true]);
        $prog = Program::create(['code' => 'TM', 'name' => 'Teknik Mesin', 'active' => true]);
        $t1 = Teacher::create(['employee_no' => 'T1', 'name' => 'Guru 1', 'active' => true]);
        $t2 = Teacher::create(['employee_no' => 'T2', 'name' => 'Guru 2', 'active' => true]);
        $cg = ClassGroup::create(['program_id' => $prog->id, 'academic_year_id' => $year->id, 'name' => 'X TM 1', 'grade' => 10, 'active' => true]);
        $sub1 = Subject::create(['program_id' => $prog->id, 'name' => 'M1', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);
        $sub2 = Subject::create(['program_id' => $prog->id, 'name' => 'M2', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);

        $s1 = Student::create(['class_group_id' => $cg->id, 'student_no' => '1', 'name' => 'S1', 'active' => true]);
        $s2 = Student::create(['class_group_id' => $cg->id, 'student_no' => '2', 'name' => 'S2', 'active' => true]);
        $s3 = Student::create(['class_group_id' => $cg->id, 'student_no' => '3', 'name' => 'S3', 'active' => true]);

        // 3 schedules on Monday: 2 with teachers, 1 without teacher
        $sch1 = Schedule::create([
            'semester_id' => $sem->id, 'class_group_id' => $cg->id, 'subject_id' => $sub1->id,
            'teacher_id' => $t1->id, 'day_of_week' => 1, 'period_start' => 1, 'period_end' => 2,
            'starts_at' => '07:00:00', 'ends_at' => '08:30:00', 'active' => true,
        ]);
        $sch2 = Schedule::create([
            'semester_id' => $sem->id, 'class_group_id' => $cg->id, 'subject_id' => $sub2->id,
            'teacher_id' => $t2->id, 'day_of_week' => 1, 'period_start' => 3, 'period_end' => 4,
            'starts_at' => '08:30:00', 'ends_at' => '10:00:00', 'active' => true,
        ]);
        $schNoTeacher = Schedule::create([
            'semester_id' => $sem->id, 'class_group_id' => $cg->id, 'subject_id' => $sub2->id,
            'teacher_id' => null, 'day_of_week' => 1, 'period_start' => 5, 'period_end' => 6,
            'starts_at' => '10:15:00', 'ends_at' => '11:45:00', 'active' => true,
        ]);

        $monday = Carbon::parse('2026-07-20');

        // 1 held signed journal by t1, 1 absent signed journal by t2, 1 unfilled
        TeacherJournal::create([
            'schedule_id' => $sch1->id, 'class_group_id' => $cg->id, 'subject_id' => $sub1->id,
            'teacher_id' => $t1->id, 'date' => $monday->toDateString(),
            'period_start' => 1, 'period_end' => 2, 'starts_at' => '07:00:00', 'ends_at' => '08:30:00',
            'topic' => 'Topik', 'activity' => 'Aktivitas', 'session_status' => 'held', 'status' => 'signed',
        ]);
        TeacherJournal::create([
            'schedule_id' => $sch2->id, 'class_group_id' => $cg->id, 'subject_id' => $sub2->id,
            'teacher_id' => $t2->id, 'date' => $monday->toDateString(),
            'period_start' => 3, 'period_end' => 4, 'starts_at' => '08:30:00', 'ends_at' => '10:00:00',
            'session_status' => 'teacher_absent', 'absence_reason' => 'izin', 'status' => 'validated',
        ]);

        // Attendance: 1 H, 1 D, 1 A => Hadir % = 33.3%, Dispensasi = 1 separate
        $daily = DailyAttendance::create([
            'class_group_id' => $cg->id,
            'responsible_teacher_id' => $t1->id,
            'date' => $monday->toDateString(),
            'status' => 'signed',
        ]);
        AttendanceRecord::create(['daily_attendance_id' => $daily->id, 'student_id' => $s1->id, 'status' => 'H']);
        AttendanceRecord::create(['daily_attendance_id' => $daily->id, 'student_id' => $s2->id, 'status' => 'D']);
        AttendanceRecord::create(['daily_attendance_id' => $daily->id, 'student_id' => $s3->id, 'status' => 'A']);

        $kpi = app(DashboardKpiService::class)->forDate($monday, $sem);

        // KPI 1: 1 present (t1) / 2 scheduled (t1, t2) = 50.0%
        $this->assertSame(50.0, $kpi['kpi_teacher_attendance']['percentage']);
        // KPI 2: 1 H / 3 total = 33.3%, dispensasi = 1
        $this->assertSame(33.3, $kpi['kpi_student_attendance']['percentage']);
        $this->assertSame(1, $kpi['kpi_student_attendance']['dispensasi']);
        // KPI 3: 2 assigned / 3 total = 66.7%
        $this->assertSame(66.7, $kpi['kpi_teacher_availability']['percentage']);
        // KPI 4: 2 signed/validated / 3 blocks = 66.7%
        $this->assertSame(66.7, $kpi['kpi_journal_execution']['percentage']);

        $this->assertCount(1, $kpi['schedules_without_teacher']);
        $this->assertSame($schNoTeacher->id, $kpi['schedules_without_teacher']->first()->id);
        $this->assertCount(1, $kpi['unfilled_journals']);
    }

    public function test_excel_import_stages_previews_and_upserts_without_deleting_existing(): void
    {
        $admin = User::factory()->create();
        $existing = Program::create(['code' => 'OLD', 'name' => 'Program Lama', 'active' => true]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['code', 'name', 'active'],
            ['TM', 'Teknik Mesin', '1'],
            ['', 'Baris Invalid Tanpa Kode', '1'],
        ]);

        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_programs_' . uniqid() . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        $uploadedFile = new UploadedFile($tmpPath, 'programs.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $importService = app(ExcelImportService::class);
        $batch = $importService->createPreviewBatch($uploadedFile, 'programs', $admin);

        $this->assertSame(ImportBatch::STATUS_PREVIEW, $batch->status);
        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(1, $batch->valid_rows);
        $this->assertSame(1, $batch->error_rows);
        $this->assertDatabaseMissing('programs', ['code' => 'TM']);

        $confirmed = $importService->confirmBatch($batch, $admin);
        $this->assertSame(ImportBatch::STATUS_CONFIRMED, $confirmed->status);
        $this->assertDatabaseHas('programs', ['code' => 'TM', 'name' => 'Teknik Mesin']);
        // Existing record not in file must NOT be deleted
        $this->assertDatabaseHas('programs', ['id' => $existing->id, 'deleted_at' => null]);

        @unlink($tmpPath);
    }
}
