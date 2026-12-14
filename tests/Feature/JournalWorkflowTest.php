<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\SignoffLog;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Models\User;
use App\Services\CorrectionRequestService;
use App\Services\RoleSyncService;
use App\Services\SignoffService;
use App\Services\TeacherJournalService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class JournalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_journal_sign_return_resign_validate_and_correction_workflow(): void
    {
        app(RoleSyncService::class)->ensureRolesExist();

        $guruUser = User::factory()->create(['name' => 'Guru Jurnal']);
        $wakaUser = User::factory()->create(['name' => 'Waka Kurikulum']);
        $wakaUser->assignRole(RoleSyncService::ROLE_WAKA_KURIKULUM);
        $kepsekUser = User::factory()->create(['name' => 'Kepala Sekolah']);
        $kepsekUser->assignRole(RoleSyncService::ROLE_KEPSEK);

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
        $correctionService = app(CorrectionRequestService::class);

        $journal = $journalService->saveForSchedule($schedule, $tuesday, [
            'session_status' => 'held',
            'topic' => 'ERD Normalisasi',
            'activity' => 'Diskusi studi kasus 3NF',
        ], $guruUser);

        $journal = $signoff->signTeacherJournal($journal, $guruUser);
        $this->assertSame(TeacherJournal::STATUS_SIGNED, $journal->status);

        // SignoffLog is append-only
        $log = SignoffLog::firstOrFail();
        try {
            $log->update(['note' => 'tamper']);
            $this->fail('Expected LogicException when updating SignoffLog');
        } catch (LogicException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }

        // Waka returns with note -> teacher updates & resigns -> Kepsek validates
        $journal = $signoff->validateTeacherJournal($journal, $wakaUser, 'return', 'Lengkapi metode pembelajaran');
        $this->assertSame(TeacherJournal::STATUS_RETURNED, $journal->status);

        $journal = $journalService->saveForSchedule($schedule, $tuesday, [
            'session_status' => 'held',
            'topic' => 'ERD Normalisasi',
            'activity' => 'Diskusi studi kasus 3NF',
            'method' => 'Problem Based Learning',
        ], $guruUser);

        $journal = $signoff->signTeacherJournal($journal, $guruUser);
        $journal = $signoff->validateTeacherJournal($journal, $kepsekUser, 'validate', 'Lengkap');

        $this->assertSame(TeacherJournal::STATUS_VALIDATED, $journal->status);
        $this->assertDatabaseHas('signoff_logs', [
            'document_type' => 'teacher_journal',
            'document_id' => $journal->id,
            'action' => SignoffLog::ACTION_VALIDATE,
            'role' => RoleSyncService::ROLE_KEPSEK,
        ]);

        // Correction request on locked validated journal
        $req = $correctionService->submit($journal->id, $guruUser, 'Menambahkan media pembelajaran');
        $correctionService->decide($req, $wakaUser, 'approved');

        $this->assertSame(TeacherJournal::STATUS_RETURNED, $journal->fresh()->status);
    }
}
