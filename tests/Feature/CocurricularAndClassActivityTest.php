<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\CocurricularActivity;
use App\Models\CocurricularJournal;
use App\Models\CocurricularSession;
use App\Models\Holiday;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CocurricularService;
use App\Services\CorrectionRequestService;
use App\Services\DashboardKpiService;
use App\Services\RoleSyncService;
use App\Services\SignoffService;
use App\Services\TeacherJournalService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CocurricularAndClassActivityTest extends TestCase
{
    use RefreshDatabase;

    private function seedContext(): array
    {
        app(RoleSyncService::class)->ensureRolesExist();

        $admin = User::factory()->create(['name' => 'Admin']);
        $admin->assignRole(RoleSyncService::ROLE_ADMIN);

        $waka = User::factory()->create(['name' => 'Waka Kurikulum']);
        $waka->assignRole(RoleSyncService::ROLE_WAKA_KURIKULUM);

        $kepsek = User::factory()->create(['name' => 'Kepala Sekolah']);
        $kepsek->assignRole(RoleSyncService::ROLE_KEPSEK);

        $uWali = User::factory()->create(['name' => 'Guru Wali Kelas']);
        $uPendamping = User::factory()->create(['name' => 'Guru Pendamping']);
        $uReguler = User::factory()->create(['name' => 'Guru Mapel']);

        $tWali = Teacher::create(['user_id' => $uWali->id, 'employee_no' => 'W10', 'name' => 'Guru Wali Kelas', 'active' => true]);
        $tPendamping = Teacher::create(['user_id' => $uPendamping->id, 'employee_no' => 'P10', 'name' => 'Guru Pendamping', 'active' => true]);
        $tReguler = Teacher::create(['user_id' => $uReguler->id, 'employee_no' => 'G10', 'name' => 'Guru Mapel', 'active' => true]);

        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-25', 'is_current' => true]);
        $sem = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'starts_on' => '2026-07-13', 'ends_on' => '2026-12-23', 'is_current' => true]);
        $prog = Program::create(['code' => 'RPL', 'name' => 'RPL', 'active' => true]);
        $cg = ClassGroup::create([
            'program_id' => $prog->id,
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $tWali->id,
            'name' => 'X RPL 1',
            'grade' => 10,
            'active' => true,
        ]);
        $sub = Subject::create(['program_id' => $prog->id, 'name' => 'Pemrograman Web', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);

        $schedule = Schedule::create([
            'semester_id' => $sem->id,
            'class_group_id' => $cg->id,
            'subject_id' => $sub->id,
            'teacher_id' => $tReguler->id,
            'kind' => Schedule::KIND_PELAJARAN,
            'recurrence_weeks' => 1,
            'day_of_week' => 3, // Rabu
            'period_start' => 1,
            'period_end' => 3,
            'starts_at' => '07:00:00',
            'ends_at' => '09:15:00',
            'active' => true,
        ]);

        $masterActivity = CocurricularActivity::create([
            'name' => 'Outing Class Industri',
            'mode' => 'luar_sekolah',
            'default_location' => 'Technopark Kota',
            'active' => true,
        ]);

        return compact(
            'admin', 'waka', 'kepsek', 'uWali', 'uPendamping', 'uReguler',
            'tWali', 'tPendamping', 'tReguler', 'sem', 'cg', 'schedule', 'masterActivity'
        );
    }

    public function test_admin_manages_master_activities_and_each_teacher_fills_own_cocurricular_journal(): void
    {
        $ctx = $this->seedContext();
        $service = app(CocurricularService::class);
        $signoff = app(SignoffService::class);
        $correction = app(CorrectionRequestService::class);

        // Admin mengelola master data kegiatan kokurikuler (Waka/Guru -> 403)
        $this->actingAs($ctx['admin'])->get('/admin/cocurricular-activities')->assertOk();
        $this->actingAs($ctx['admin'])->post('/admin/cocurricular-activities', [
            'name' => 'Kunjungan Industri Baru',
            'mode' => 'luar_sekolah',
            'default_location' => 'PT Mitra',
        ])->assertRedirect();
        $this->assertDatabaseHas('cocurricular_activities', ['name' => 'Kunjungan Industri Baru']);

        $this->actingAs($ctx['waka'])->get('/admin/cocurricular-activities')->assertForbidden();
        $this->actingAs($ctx['uWali'])->get('/admin/cocurricular-activities')->assertForbidden();

        // Libur tipe 'libur' ditolak, libur tipe 'kegiatan' diperbolehkan
        Holiday::create(['semester_id' => $ctx['sem']->id, 'date' => '2026-07-15', 'type' => 'libur', 'note' => 'Libur']);
        Holiday::create(['semester_id' => $ctx['sem']->id, 'date' => '2026-07-22', 'type' => 'kegiatan', 'note' => 'Pekan Proyek']);

        try {
            $service->createJournalByTeacher([
                'cocurricular_activity_id' => $ctx['masterActivity']->id,
                'facilitator_role' => 'wali_kelas',
                'date' => '2026-07-15',
                'starts_at' => '08:00',
                'ends_at' => '11:00',
                'class_group_ids' => [$ctx['cg']->id],
                'activity' => 'Tidak boleh di hari libur',
            ], $ctx['uWali']);
            $this->fail('Expected ValidationException on libur holiday');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('date', $e->errors());
        }

        // Pendamping yang bukan wali kelas tidak boleh mengaku sebagai 'wali_kelas' pada rombel tersebut
        try {
            $service->createJournalByTeacher([
                'cocurricular_activity_id' => $ctx['masterActivity']->id,
                'facilitator_role' => 'wali_kelas',
                'date' => '2026-07-22',
                'starts_at' => '08:00',
                'ends_at' => '11:00',
                'class_group_ids' => [$ctx['cg']->id],
                'activity' => 'Mengaku wali kelas',
            ], $ctx['uPendamping']);
            $this->fail('Expected ValidationException when non-homeroom teacher chooses wali_kelas role');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('facilitator_role', $e->errors());
        }

        // 1. Guru Wali Kelas membuat & mengisi formulir kokurikuler pada hari bertipe 'kegiatan' (2026-07-22) -> diizinkan
        $resHolidayKegiatan = $service->createJournalByTeacher([
            'cocurricular_activity_id' => $ctx['masterActivity']->id,
            'facilitator_role' => 'wali_kelas',
            'title' => 'Proyek Hari Kegiatan',
            'mode' => 'dalam_sekolah',
            'date' => '2026-07-22',
            'starts_at' => '08:00',
            'ends_at' => '11:00',
            'class_group_ids' => [$ctx['cg']->id],
            'activity' => 'Pelaksanaan proyek pada tanggal bertipe kegiatan',
        ], $ctx['uWali']);
        $this->assertSame([], $resHolidayKegiatan['warnings']);

        // Guru Wali Kelas membuat formulir kokurikuler pada Rabu normal (2026-07-29) -> memperingatkan pelajaran reguler beririsan
        $resWali = $service->createJournalByTeacher([
            'cocurricular_activity_id' => $ctx['masterActivity']->id,
            'facilitator_role' => 'wali_kelas',
            'title' => 'Outing Class Industri',
            'mode' => 'luar_sekolah',
            'location' => 'Technopark Kota',
            'date' => '2026-07-29',
            'starts_at' => '08:00',
            'ends_at' => '11:00',
            'class_group_ids' => [$ctx['cg']->id],
            'activity' => 'Wali kelas mengoordinasikan rombel X RPL 1 selama kunjungan',
        ], $ctx['uWali']);

        $jWali = $resWali['journal'];
        $this->assertSame($ctx['tWali']->id, $jWali->teacher_id);
        $this->assertSame('wali_kelas', $jWali->facilitator_role);
        $this->assertNotEmpty($resWali['warnings']); // memperingatkan pelajaran reguler beririsan

        // 2. Guru Pendamping membuat & mengisi jurnal MILIKNYA SENDIRI untuk kegiatan/sesi yang sama
        $resPendamping = $service->createJournalByTeacher([
            'session_id' => $jWali->session_id,
            'cocurricular_activity_id' => $ctx['masterActivity']->id,
            'facilitator_role' => 'pendamping',
            'title' => 'Outing Class Industri',
            'mode' => 'luar_sekolah',
            'location' => 'Technopark Kota',
            'date' => '2026-07-29',
            'starts_at' => '08:00',
            'ends_at' => '11:00',
            'class_group_ids' => [$ctx['cg']->id],
            'activity' => 'Pendamping mendokumentasikan praktik teknis siswa di lokasi',
        ], $ctx['uPendamping']);

        $jPendamping = $resPendamping['journal'];
        $this->assertSame($jWali->session_id, $jPendamping->session_id);
        $this->assertSame($ctx['tPendamping']->id, $jPendamping->teacher_id);
        $this->assertNotSame($jWali->id, $jPendamping->id);

        // Satu guru tidak bisa membuat 2 jurnal pada sesi yang sama
        try {
            $service->createJournalByTeacher([
                'session_id' => $jWali->session_id,
                'facilitator_role' => 'pendamping',
                'title' => 'Outing Class Industri',
                'mode' => 'luar_sekolah',
                'date' => '2026-07-29',
                'starts_at' => '08:00',
                'ends_at' => '11:00',
                'class_group_ids' => [$ctx['cg']->id],
                'activity' => 'Duplikat',
            ], $ctx['uPendamping']);
            $this->fail('Expected ValidationException on duplicate teacher journal in same session');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('session_id', $e->errors());
        }

        // Pengesahan -> Validasi Kepsek -> Koreksi oleh Guru Pemilik -> Disetujui Waka
        $signedWali = $signoff->sign($jWali, $ctx['uWali'], '127.0.0.1');
        $this->assertSame(CocurricularJournal::STATUS_SIGNED, $signedWali->documentStatus());
        $this->assertSame(CocurricularSession::STATUS_HELD, $jWali->session->fresh()->status);

        $validated = $signoff->validateDecision($signedWali, $ctx['kepsek'], 'validate', 'Sesuai');
        $this->assertSame(CocurricularJournal::STATUS_VALIDATED, $validated->documentStatus());

        $req = $correction->submitDocument('cocurricular_journal', $validated->getKey(), $ctx['uWali'], 'Tambah peserta aktual');
        $correction->decide($req, $ctx['waka'], 'approved');
        $this->assertSame(CocurricularJournal::STATUS_RETURNED, $validated->fresh()->status);
    }

    public function test_class_activity_links_teacher_cocurricular_session_and_excludes_from_kpi(): void
    {
        $ctx = $this->seedContext();
        $cocurService = app(CocurricularService::class);
        $journalService = app(TeacherJournalService::class);
        $signoff = app(SignoffService::class);
        $kpiService = app(DashboardKpiService::class);

        $wednesday = Carbon::parse('2026-07-22'); // Rabu
        $res = $cocurService->createJournalByTeacher([
            'cocurricular_activity_id' => $ctx['masterActivity']->id,
            'facilitator_role' => 'wali_kelas',
            'title' => 'Kunjungan Industri',
            'mode' => 'luar_sekolah',
            'date' => $wednesday->toDateString(),
            'starts_at' => '07:30',
            'ends_at' => '11:00',
            'class_group_ids' => [$ctx['cg']->id],
            'activity' => 'Pendampingan kunjungan industri',
        ], $ctx['uWali']);

        $sess = $res['journal']->session;

        // Daftar pelajaran berpotensi tergeser di dashboard Waka
        $displaced = $cocurService->potentiallyDisplacedLessons($wednesday, $ctx['sem']);
        $this->assertCount(1, $displaced);
        $this->assertFalse($displaced->first()['marked_class_activity']);

        // class_activity tanpa cocurricular_session_id ditolak
        try {
            $journalService->saveForSchedule($ctx['schedule'], $wednesday, [
                'session_status' => 'class_activity',
            ], $ctx['uReguler']);
            $this->fail('Expected ValidationException without cocurricular_session_id');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cocurricular_session_id', $e->errors());
        }

        // class_activity dengan tautan sesi sah TANPA materi & uraian berhasil disimpan & disahkan
        $j = $journalService->saveForSchedule($ctx['schedule'], $wednesday, [
            'session_status' => 'class_activity',
            'cocurricular_session_id' => $sess->id,
        ], $ctx['uReguler']);
        $signed = $signoff->signTeacherJournal($j, $ctx['uReguler']);
        $this->assertSame('class_activity', $signed->session_status);
        $this->assertNull($signed->topic);

        // Dikecualikan dari KPI 1-4 dan Monitoring Kinerja Guru
        $kpi = $kpiService->forDate($wednesday, $ctx['sem']);
        $this->assertSame(0, $kpi['kpi_journal_filled']['scheduled']);
        $this->assertSame(0, $kpi['kpi_teacher_attendance']['scheduled']);
        $this->assertCount(0, $kpi['unfilled_journals']);

        $perf = $kpiService->teacherPerformance($wednesday, $wednesday, $ctx['sem']);
        $this->assertCount(0, $perf);

        // Ubah aturan di SATU tempat (config/simpj.php)
        config()->set('simpj.session_statuses.class_activity.counts_as_target', true);
        $kpiChanged = $kpiService->forDate($wednesday, $ctx['sem']);
        $this->assertSame(1, $kpiChanged['kpi_journal_filled']['scheduled']);
        $this->assertSame(1, $kpiChanged['kpi_journal_filled']['filled']);
    }

    public function test_cocurricular_http_rbac_guru_creates_waka_and_kepsek_monitor_and_validate(): void
    {
        $ctx = $this->seedContext();

        // Admin diblokir dari seluruh rute kokurikuler (tetapi akses master data)
        $this->actingAs($ctx['admin'])->get('/cocurricular')->assertForbidden();
        $this->actingAs($ctx['admin'])->get('/cocurricular/create')->assertForbidden();

        // Waka & Kepsek tidak dapat membuat formulir kokurikuler (hanya memantau & memvalidasi)
        $this->actingAs($ctx['waka'])->get('/cocurricular/create')->assertForbidden();
        $this->actingAs($ctx['kepsek'])->get('/cocurricular/create')->assertForbidden();
        $this->actingAs($ctx['waka'])->post('/cocurricular', [
            'facilitator_role' => 'pendamping',
            'title' => 'Waka tidak boleh buat',
            'date' => '2026-07-23',
            'starts_at' => '08:00',
            'ends_at' => '10:00',
            'mode' => 'dalam_sekolah',
            'class_group_ids' => [$ctx['cg']->id],
            'activity' => 'Test',
        ])->assertForbidden();

        // Guru membuat & langsung mengesahkan formulir kokurikuler miliknya (teacher_id dipaksa ke akun login)
        $this->actingAs($ctx['uWali'])->get('/cocurricular/create')->assertOk();
        $this->actingAs($ctx['uWali'])->post('/cocurricular', [
            'cocurricular_activity_id' => $ctx['masterActivity']->id,
            'facilitator_role' => 'wali_kelas',
            'title' => 'Outing Class RBAC',
            'mode' => 'luar_sekolah',
            'date' => '2026-07-23',
            'starts_at' => '08:00',
            'ends_at' => '10:00',
            'class_group_ids' => [$ctx['cg']->id],
            'teacher_id' => $ctx['tPendamping']->id, // mencoba menipu teacher_id -> harus diabaikan
            'activity' => 'Kegiatan luar kelas berjalan baik',
            'submit_action' => 'sign',
        ])->assertRedirect();

        $journal = CocurricularJournal::latest('id')->firstOrFail();
        $this->assertSame($ctx['tWali']->id, $journal->teacher_id);
        $this->assertSame('signed', $journal->status);

        // Guru lain (Pendamping) tidak dapat membuka/mengubah jurnal milik Guru Wali
        $this->actingAs($ctx['uPendamping'])->get("/cocurricular/journals/{$journal->id}")->assertForbidden();

        // Waka & Kepsek memantau dan memvalidasi; Guru & Admin 403 pada validate
        $this->actingAs($ctx['waka'])->get('/cocurricular')->assertOk()->assertDontSee('Buat Jurnal Kokurikuler');
        $this->actingAs($ctx['kepsek'])->get("/cocurricular/journals/{$journal->id}")->assertOk();
        $this->actingAs($ctx['uWali'])->post("/cocurricular/journals/{$journal->id}/validate", ['decision' => 'validate'])->assertForbidden();
        $this->actingAs($ctx['admin'])->post("/cocurricular/journals/{$journal->id}/validate", ['decision' => 'validate'])->assertForbidden();

        $this->actingAs($ctx['kepsek'])->post("/cocurricular/journals/{$journal->id}/validate", [
            'decision' => 'validate',
            'validation_note' => 'Tervalidasi lengkap',
        ])->assertRedirect();
        $this->assertSame('validated', $journal->fresh()->status);
    }

    public function test_cocurricular_rombel_dropdown_shows_all_active_master_rombels_and_supports_flexible_selection(): void
    {
        $ctx = $this->seedContext();

        $otherYear = AcademicYear::create([
            'name' => '2025/2026',
            'starts_on' => '2025-07-14',
            'ends_on' => '2026-06-20',
            'is_current' => false,
        ]);
        $otherActiveCg = ClassGroup::create([
            'program_id' => $ctx['cg']->program_id,
            'academic_year_id' => $otherYear->id,
            'homeroom_teacher_id' => null,
            'name' => 'XI RPL 2',
            'grade' => 11,
            'active' => true,
        ]);
        $inactiveCg = ClassGroup::create([
            'program_id' => $ctx['cg']->program_id,
            'academic_year_id' => $ctx['cg']->academic_year_id,
            'homeroom_teacher_id' => null,
            'name' => 'XII RPL NONAKTIF',
            'grade' => 12,
            'active' => false,
        ]);

        $response = $this->actingAs($ctx['uPendamping'])->get('/cocurricular/create');
        $response->assertOk()
            ->assertSee('id="cocur-cg-picker"', false)
            ->assertSee('X RPL 1')
            ->assertSee('XI RPL 2')
            ->assertDontSee('XII RPL NONAKTIF');

        // Guru pendamping dapat memilih rombel mana saja langsung melalui fallback dropdown maupun array
        $this->actingAs($ctx['uPendamping'])->post('/cocurricular', [
            'facilitator_role' => 'pendamping',
            'title' => 'Pendampingan Lintas Rombel',
            'date' => '2026-07-24',
            'starts_at' => '08:00',
            'ends_at' => '10:30',
            'mode' => 'dalam_sekolah',
            'fallback_class_group_id' => $otherActiveCg->id,
            'activity' => 'Mendampingi praktik kolaborasi lintas rombel',
        ])->assertRedirect();

        $created = CocurricularJournal::latest('id')->firstOrFail();
        $this->assertSame(['XI RPL 2'], $created->class_group_names);

        // Edit draf dapat mengubah ke banyak rombel secara fleksibel melalui halaman detail
        $this->actingAs($ctx['uPendamping'])->get("/cocurricular/journals/{$created->id}")
            ->assertOk()
            ->assertSee('id="cocur-cg-picker"', false)
            ->assertSee('X RPL 1')
            ->assertSee('XI RPL 2');

        $this->actingAs($ctx['uPendamping'])->put("/cocurricular/journals/{$created->id}", [
            'facilitator_role' => 'pendamping',
            'title' => 'Pendampingan Lintas Rombel',
            'date' => '2026-07-24',
            'starts_at' => '08:00',
            'ends_at' => '10:30',
            'mode' => 'dalam_sekolah',
            'class_group_ids' => [$ctx['cg']->id, $otherActiveCg->id],
            'activity' => 'Mendampingi dua rombel sekaligus',
        ])->assertRedirect();

        $created->refresh();
        $this->assertSame(['X RPL 1', 'XI RPL 2'], $created->class_group_names);
    }

    public function test_cocurricular_private_attachments_upload_download_and_authorization(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $ctx = $this->seedContext();

        $file = \Illuminate\Http\UploadedFile::fake()->image('foto-kegiatan.jpg', 800, 600);
        $this->actingAs($ctx['uPendamping'])->post('/cocurricular', [
            'facilitator_role' => 'pendamping',
            'title' => 'Lomba Keterampilan',
            'date' => '2026-07-24',
            'starts_at' => '08:00',
            'ends_at' => '10:00',
            'mode' => 'dalam_sekolah',
            'class_group_ids' => [$ctx['cg']->id],
            'activity' => 'Dokumentasi lomba keterampilan',
            'attachments' => [$file],
        ])->assertRedirect();

        $journal = CocurricularJournal::latest('id')->firstOrFail();
        $attachment = $journal->attachments()->firstOrFail();
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($attachment->path);

        // Pemilik dan Waka/Kepsek boleh mengunduh & mempratinjau inline; guru lain & Admin ditolak 403
        $this->actingAs($ctx['uPendamping'])->get("/cocurricular/attachments/{$attachment->id}")->assertOk();
        $inlineResp = $this->actingAs($ctx['uPendamping'])->get("/cocurricular/attachments/{$attachment->id}?inline=1");
        $inlineResp->assertOk();
        $this->assertStringStartsWith('inline', (string) $inlineResp->headers->get('Content-Disposition'));
        $this->actingAs($ctx['uPendamping'])->get("/cocurricular/journals/{$journal->id}")
            ->assertOk()
            ->assertSee("attachments/{$attachment->id}?inline=1", false)
            ->assertSee('data-preview-src=', false);

        $this->actingAs($ctx['waka'])->get("/cocurricular/attachments/{$attachment->id}?inline=1")->assertOk();
        $this->actingAs($ctx['kepsek'])->get("/cocurricular/attachments/{$attachment->id}")->assertOk();
        $this->actingAs($ctx['uWali'])->get("/cocurricular/attachments/{$attachment->id}?inline=1")->assertForbidden();
        $this->actingAs($ctx['admin'])->get("/cocurricular/attachments/{$attachment->id}?inline=1")->assertForbidden();

        // Pemilik dapat menghapus lampiran selama draf masih editable
        $this->actingAs($ctx['uPendamping'])->delete("/cocurricular/attachments/{$attachment->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('cocurricular_attachments', ['id' => $attachment->id]);
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($attachment->path);
    }
}
