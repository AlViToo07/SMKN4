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

    public function test_standalone_overlap_rejected_archive_and_waka_mark_absent_work(): void
    {
        $this->seed(\Database\Seeders\SimpjSeeder::class);

        $waka = User::where('email', 'waka@smkn4.sch.id')->firstOrFail();
        $kepsek = User::where('email', 'kepsek@smkn4.sch.id')->firstOrFail();
        $budi = User::where('email', 'budi@smkn4.sch.id')->firstOrFail();
        $siti = User::where('email', 'siti@smkn4.sch.id')->firstOrFail();
        $admin = User::where('email', 'admin@smkn4.sch.id')->firstOrFail();

        $cg = \App\Models\ClassGroup::firstOrFail();
        $sub = \App\Models\Subject::firstOrFail();
        $monday = Carbon::parse('2026-07-20'); // Senin

        // T101: Jurnal mandiri pertama Jam 4-5 (09:30-11:00) berhasil
        $this->actingAs($budi)->post('/journals', [
            'date' => $monday->toDateString(),
            'class_group_id' => $cg->id,
            'subject_id' => $sub->id,
            'period_start' => 4,
            'period_end' => 5,
            'starts_at' => '09:30',
            'ends_at' => '11:00',
            'session_status' => 'held',
            'topic' => 'Bab 1 Mikrometer',
            'activity' => 'Praktik mengukur baut presisi',
        ])->assertRedirect();

        // Jurnal mandiri kedua pada jam yang beririsan (Jam 5-6) ditolak
        $this->actingAs($budi)->post('/journals', [
            'date' => $monday->toDateString(),
            'class_group_id' => $cg->id,
            'subject_id' => $sub->id,
            'period_start' => 5,
            'period_end' => 6,
            'starts_at' => '10:30',
            'ends_at' => '12:00',
            'session_status' => 'held',
            'topic' => 'Irisan Ditolak',
            'activity' => 'Harus ditolak sistem',
        ])->assertSessionHasErrors('period_start');

        // Jurnal di jam tidak beririsan (Jam 7-8, 13:00-14:30) diterima
        $this->actingAs($budi)->post('/journals', [
            'date' => $monday->toDateString(),
            'class_group_id' => $cg->id,
            'subject_id' => $sub->id,
            'period_start' => 7,
            'period_end' => 8,
            'starts_at' => '13:00',
            'ends_at' => '14:30',
            'session_status' => 'held',
            'topic' => 'Bab 2 Jangka Sorong',
            'activity' => 'Latihan kalibrasi jangka sorong',
        ])->assertRedirect();

        // T102-T103: Arsip jurnal (guru hanya lihat miliknya; waka/kepsek lihat semua; export hanya waka)
        $this->actingAs($siti)->post('/journals', [
            'date' => $monday->toDateString(),
            'class_group_id' => $cg->id,
            'subject_id' => $sub->id,
            'period_start' => 7,
            'period_end' => 8,
            'starts_at' => '13:00',
            'ends_at' => '14:30',
            'session_status' => 'held',
            'topic' => 'Materi Khusus Siti',
            'activity' => 'Kegiatan Siti',
        ])->assertRedirect();

        $this->actingAs($budi)->get('/journals/archive?q=Mikrometer')
            ->assertOk()
            ->assertSee('Bab 1 Mikrometer')
            ->assertDontSee('Materi Khusus Siti');

        $this->actingAs($waka)->get('/journals/archive?q=Siti')
            ->assertOk()
            ->assertSee('Materi Khusus Siti');

        $this->actingAs($admin)->get('/journals/archive')->assertForbidden();
        $this->actingAs($kepsek)->get('/journals/archive/export')->assertForbidden();
        $this->actingAs($budi)->get('/journals/archive/export')->assertForbidden();
        $export = $this->actingAs($waka)->get('/journals/archive/export');
        $export->assertOk();
        $this->assertStringStartsWith('PK', $export->streamedContent());

        // T204: Waka Kurikulum menandai jadwal kosong sebagai Guru Berhalangan
        $emptySchedule = \App\Models\Schedule::whereNotNull('teacher_id')
            ->where('day_of_week', 2) // Selasa
            ->firstOrFail();
        $tuesday = Carbon::parse('2026-07-21');

        $this->actingAs($kepsek)->post('/journals/mark-absent', [
            'schedule_id' => $emptySchedule->id,
            'date' => $tuesday->toDateString(),
            'absence_reason' => 'sakit',
        ])->assertForbidden();

        $this->actingAs($waka)->post('/journals/mark-absent', [
            'schedule_id' => $emptySchedule->id,
            'date' => $tuesday->toDateString(),
            'absence_reason' => 'sakit',
            'note' => 'Dirawat di RS',
        ])->assertRedirect()->assertSessionHas('success');

        $absentJournal = TeacherJournal::query()
            ->where('schedule_id', $emptySchedule->id)
            ->whereDate('date', $tuesday->toDateString())
            ->firstOrFail();

        $this->assertSame(TeacherJournal::SESSION_TEACHER_ABSENT, $absentJournal->session_status);
        $this->assertSame('sakit', $absentJournal->absence_reason);
        $this->assertSame(TeacherJournal::STATUS_VALIDATED, $absentJournal->status);

        // Validasi antrean berbasis UNION ALL berjalan bersih untuk monitor
        $this->actingAs($waka)->get('/journals/validation?status=all&q=Mikrometer')
            ->assertOk()
            ->assertSee('Bab 1 Mikrometer');
    }
}
