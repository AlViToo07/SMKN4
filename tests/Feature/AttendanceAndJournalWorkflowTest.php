<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\DailyAttendance;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\SignoffLog;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Models\User;
use App\Services\AttendanceRecapService;
use App\Services\CorrectionRequestService;
use App\Services\DailyAttendanceService;
use App\Services\RoleSyncService;
use App\Services\SignoffService;
use App\Services\TeacherJournalService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AttendanceAndJournalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_attendance_weekly_review_signoff_log_and_correction_workflow(): void
    {
        app(RoleSyncService::class)->ensureRolesExist();

        $guruUser = User::factory()->create(['name' => 'Pak Guru']);
        $waliUser = User::factory()->create(['name' => 'Bu Wali']);
        $wakaUser = User::factory()->create(['name' => 'Pak Waka']);
        $wakaUser->assignRole('waka_kepsek');

        $guru = Teacher::create(['user_id' => $guruUser->id, 'employee_no' => 'G1', 'name' => 'Pak Guru', 'active' => true]);
        $wali = Teacher::create(['user_id' => $waliUser->id, 'employee_no' => 'W1', 'name' => 'Bu Wali', 'active' => true]);

        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-25', 'is_current' => true]);
        $sem = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'starts_on' => '2026-07-13', 'ends_on' => '2026-12-23', 'is_current' => true]);
        $prog = Program::create(['code' => 'TM', 'name' => 'Teknik Mesin', 'active' => true]);
        $cg = ClassGroup::create([
            'program_id' => $prog->id,
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $wali->id,
            'name' => 'X TM 1',
            'grade' => 10,
            'active' => true,
        ]);
        $s1 = Student::create(['class_group_id' => $cg->id, 'student_no' => 'S01', 'name' => 'Adi', 'active' => true]);
        $s2 = Student::create(['class_group_id' => $cg->id, 'student_no' => 'S02', 'name' => 'Bima', 'active' => true]);
        $sub = Subject::create(['program_id' => $prog->id, 'name' => 'Las', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);

        Schedule::create([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $sub->id,
            'teacher_id' => $guru->id,
            'day_of_week' => 1,
            'period_start' => 1,
            'period_end' => 2,
            'starts_at' => '07:00:00',
            'ends_at' => '08:30:00',
            'active' => true,
        ]);

        $date = Carbon::parse('2026-07-20');
        $attService = app(DailyAttendanceService::class);
        $signoff = app(SignoffService::class);
        $correctionService = app(CorrectionRequestService::class);

        $daily = $attService->getOrCreateForDate($cg, $date, $sem);
        $this->assertSame($guru->id, $daily->responsible_teacher_id);

        $daily = $attService->saveRecords($daily, [
            $s1->id => ['status' => 'H', 'note' => null],
            $s2->id => ['status' => 'D', 'note' => 'Lomba LKS'],
        ], 'Aman', $guruUser);

        $daily = $signoff->signDailyAttendance($daily, $guruUser, '127.0.0.1');
        $this->assertSame(DailyAttendance::STATUS_SIGNED, $daily->status);

        // Weekly recap query checks H and D
        $recap = app(AttendanceRecapService::class)->recapForRange(
            $cg,
            $date->copy()->startOfWeek(Carbon::MONDAY),
            $date->copy()->startOfWeek(Carbon::MONDAY)->addDays(4)
        );
        $bimaRow = $recap->firstWhere('student_id', $s2->id);
        $this->assertSame(1, (int) $bimaRow->dispensasi);

        // Wali kelas cross check approves -> daily becomes final
        $review = $signoff->reviewWeeklyAttendance($daily->weeklyReview, $waliUser, 'approve', 'Sesuai', '127.0.0.1');
        $this->assertSame('approved', $review->status);
        $this->assertSame(DailyAttendance::STATUS_FINAL, $daily->fresh()->status);

        // SignoffLog is append-only
        $log = SignoffLog::first();
        try {
            $log->update(['note' => 'tamper']);
            $this->fail('Expected LogicException when updating SignoffLog');
        } catch (LogicException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }

        // Submit correction request & Waka approve -> reopened -> save & resign
        $req = $correctionService->submit('daily_attendance', $daily->id, $guruUser, 'Salah status Adi');
        $correctionService->decide($req, $wakaUser, 'approved');
        $this->assertSame(DailyAttendance::STATUS_REOPENED, $daily->fresh()->status);

        $attService->saveRecords($daily->fresh(), [
            $s1->id => ['status' => 'I', 'note' => 'Izin keluarga'],
            $s2->id => ['status' => 'D', 'note' => 'Lomba LKS'],
        ], 'Koreksi', $guruUser);

        $resigned = $signoff->signDailyAttendance($daily->fresh(), $guruUser, '127.0.0.1', 'Sudah diperbaiki');
        $this->assertSame(DailyAttendance::STATUS_SIGNED, $resigned->status);
        $this->assertDatabaseHas('signoff_logs', [
            'document_type' => 'daily_attendance',
            'document_id' => $daily->id,
            'action' => SignoffLog::ACTION_RESIGN,
        ]);
    }

    public function test_teacher_journal_sign_return_resign_and_validate_workflow(): void
    {
        app(RoleSyncService::class)->ensureRolesExist();

        $guruUser = User::factory()->create();
        $wakaUser = User::factory()->create();
        $wakaUser->assignRole('waka_kepsek');

        $guru = Teacher::create(['user_id' => $guruUser->id, 'employee_no' => 'G10', 'name' => 'Guru Jurnal', 'active' => true]);
        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-25', 'is_current' => true]);
        $sem = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'starts_on' => '2026-07-13', 'ends_on' => '2026-12-23', 'is_current' => true]);
        $prog = Program::create(['code' => 'RPL', 'name' => 'RPL', 'active' => true]);
        $cg = ClassGroup::create(['program_id' => $prog->id, 'academic_year_id' => $year->id, 'name' => 'X RPL 1', 'grade' => 10, 'active' => true]);
        $sub = Subject::create(['program_id' => $prog->id, 'name' => 'Basis Data', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);

        $schedule = Schedule::create([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $sub->id,
            'teacher_id' => $guru->id,
            'day_of_week' => 2,
            'period_start' => 1,
            'period_end' => 3,
            'starts_at' => '07:00:00',
            'ends_at' => '09:15:00',
            'room' => 'Lab RPL',
            'active' => true,
        ]);

        $tuesday = Carbon::parse('2026-07-21');
        $journalService = app(TeacherJournalService::class);
        $signoff = app(SignoffService::class);

        $journal = $journalService->saveForSchedule($schedule, $tuesday, [
            'session_status' => 'held',
            'topic' => 'ERD Normalisasi',
            'activity' => 'Diskusi studi kasus 3NF',
        ], $guruUser);

        $journal = $signoff->signTeacherJournal($journal, $guruUser);
        $this->assertSame(TeacherJournal::STATUS_SIGNED, $journal->status);

        $journal = $signoff->validateTeacherJournal($journal, $wakaUser, 'return', 'Lengkapi metode pembelajaran');
        $this->assertSame(TeacherJournal::STATUS_RETURNED, $journal->status);

        $journal = $journalService->saveForSchedule($schedule, $tuesday, [
            'session_status' => 'held',
            'topic' => 'ERD Normalisasi',
            'activity' => 'Diskusi studi kasus 3NF',
            'method' => 'Problem Based Learning',
        ], $guruUser);

        $journal = $signoff->signTeacherJournal($journal, $guruUser);
        $journal = $signoff->validateTeacherJournal($journal, $wakaUser, 'validate', 'Lengkap');

        $this->assertSame(TeacherJournal::STATUS_VALIDATED, $journal->status);
        $this->assertDatabaseHas('signoff_logs', [
            'document_type' => 'teacher_journal',
            'document_id' => $journal->id,
            'action' => SignoffLog::ACTION_VALIDATE,
        ]);
    }
}
