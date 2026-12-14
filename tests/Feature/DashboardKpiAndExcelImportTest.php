<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Holiday;
use App\Models\ImportBatch;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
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

    public function test_dashboard_kpis_and_teacher_performance_monitoring(): void
    {
        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-25', 'is_current' => true]);
        $sem = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'starts_on' => '2026-07-13', 'ends_on' => '2026-12-23', 'is_current' => true]);
        $prog = Program::create(['code' => 'TM', 'name' => 'Teknik Mesin', 'active' => true]);
        $t1 = Teacher::create(['employee_no' => 'T1', 'name' => 'Guru 1', 'active' => true]);
        $t2 = Teacher::create(['employee_no' => 'T2', 'name' => 'Guru 2', 'active' => true]);
        $cg = ClassGroup::create(['program_id' => $prog->id, 'academic_year_id' => $year->id, 'name' => 'X TM 1', 'grade' => 10, 'active' => true]);
        $sub1 = Subject::create(['program_id' => $prog->id, 'name' => 'M1', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);
        $sub2 = Subject::create(['program_id' => $prog->id, 'name' => 'M2', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);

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

        $kpiService = app(DashboardKpiService::class);
        $kpi = $kpiService->forDate($monday, $sem);

        $this->assertSame(50.0, $kpi['kpi_teacher_attendance']['percentage']);
        $this->assertSame(66.7, $kpi['kpi_journal_filled']['percentage']);
        $this->assertSame(66.7, $kpi['kpi_teacher_availability']['percentage']);
        $this->assertSame(66.7, $kpi['kpi_journal_execution']['percentage']);
        $this->assertCount(1, $kpi['schedules_without_teacher']);
        $this->assertSame($schNoTeacher->id, $kpi['schedules_without_teacher']->first()->id);
        $this->assertCount(1, $kpi['unfilled_journals']);

        // Next Monday is holiday -> expected stays 1 for each teacher across 2 weeks
        Holiday::create(['semester_id' => $sem->id, 'date' => '2026-07-27', 'type' => 'libur', 'note' => 'Libur']);
        $perf = $kpiService->teacherPerformance(Carbon::parse('2026-07-20'), Carbon::parse('2026-07-31'), $sem);
        $this->assertCount(2, $perf);
        $t1Perf = $perf->first(fn ($r) => $r['teacher']->id === $t1->id);
        $this->assertSame(1, $t1Perf['expected']);
        $this->assertSame(1, $t1Perf['filled']);
        $this->assertSame(100.0, $t1Perf['fill_rate']);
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
        $this->assertDatabaseHas('programs', ['id' => $existing->id, 'deleted_at' => null]);

        @unlink($tmpPath);
    }
}
