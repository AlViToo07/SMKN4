<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Models\User;
use App\Services\CocurricularService;
use App\Services\DashboardKpiService;
use App\Services\RoleSyncService;
use App\Services\SignoffService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MonitoringAddendumTest extends TestCase
{
    use RefreshDatabase;

    public function test_perwalian_and_cocurricular_monitoring_routes_exports_and_filters(): void
    {
        app(RoleSyncService::class)->ensureRolesExist();

        $admin = User::factory()->create(['name' => 'Admin']);
        $admin->assignRole(RoleSyncService::ROLE_ADMIN);
        $waka = User::factory()->create(['name' => 'Waka Kurikulum']);
        $waka->assignRole(RoleSyncService::ROLE_WAKA_KURIKULUM);
        $kepsek = User::factory()->create(['name' => 'Kepala Sekolah']);
        $kepsek->assignRole(RoleSyncService::ROLE_KEPSEK);

        $uWali = User::factory()->create(['name' => 'Wali TM']);
        $wali = Teacher::create(['user_id' => $uWali->id, 'employee_no' => 'WTM1', 'name' => 'Wali TM', 'active' => true]);
        $uGuru = User::factory()->create(['name' => 'Guru Mapel']);
        $guru = Teacher::create(['user_id' => $uGuru->id, 'employee_no' => 'GM1', 'name' => 'Guru Mapel', 'active' => true]);

        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-13', 'ends_on' => '2027-06-25', 'is_current' => true]);
        $sem = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'starts_on' => '2026-07-13', 'ends_on' => '2026-12-23', 'is_current' => true]);
        $prog = Program::create(['code' => 'TM', 'name' => 'Teknik Mesin', 'active' => true]);

        $cgWithAll = ClassGroup::create(['program_id' => $prog->id, 'academic_year_id' => $year->id, 'homeroom_teacher_id' => $wali->id, 'name' => 'X TM 1', 'grade' => 10, 'active' => true]);
        $cgNoWali = ClassGroup::create(['program_id' => $prog->id, 'academic_year_id' => $year->id, 'homeroom_teacher_id' => null, 'name' => 'X TM 2', 'grade' => 10, 'active' => true]);

        $subMapel = Subject::create(['program_id' => $prog->id, 'name' => 'Gambar Teknik', 'group_type' => 'kejuruan', 'grade' => 10, 'active' => true]);
        $subPerwalian = Subject::create(['program_id' => null, 'name' => 'Perwalian', 'group_type' => 'pembinaan', 'grade' => 10, 'active' => true]);

        $schMapel = Schedule::create([
            'semester_id' => $sem->id, 'class_group_id' => $cgWithAll->id, 'subject_id' => $subMapel->id,
            'teacher_id' => $guru->id, 'kind' => Schedule::KIND_PELAJARAN, 'recurrence_weeks' => 1,
            'day_of_week' => 1, 'period_start' => 1, 'period_end' => 2,
            'starts_at' => '07:00:00', 'ends_at' => '08:30:00', 'active' => true,
        ]);
        $schPerwalian = Schedule::create([
            'semester_id' => $sem->id, 'class_group_id' => $cgWithAll->id, 'subject_id' => $subPerwalian->id,
            'teacher_id' => $wali->id, 'kind' => Schedule::KIND_PERWALIAN, 'recurrence_weeks' => 2,
            'anchor_date' => '2026-07-13',
            'day_of_week' => 5, 'period_start' => 4, 'period_end' => 5,
            'starts_at' => '09:30:00', 'ends_at' => '11:00:00', 'active' => true,
        ]);

        // Guru wali mengisi & mengesahkan jurnal kokurikuler pada Senin 2026-07-20 -> guru mapel tandai class_activity; wali buat perwalian
        $cocurService = app(CocurricularService::class);
        $signoff = app(SignoffService::class);

        $cocurJournal = $cocurService->createJournalByTeacher([
            'facilitator_role' => 'wali_kelas',
            'title' => 'Seminar K3 Industri',
            'mode' => 'dalam_sekolah',
            'date' => '2026-07-20',
            'starts_at' => '07:00',
            'ends_at' => '09:00',
            'class_group_ids' => [$cgWithAll->id],
            'activity' => 'Penyuluhan K3',
        ], $uWali)['journal'];
        $sess = $cocurJournal->session;
        $signoff->sign($cocurJournal, $uWali, '127.0.0.1');

        // Guru mapel mengisi 1 class_activity (2026-07-20) dan 1 reguler (2026-07-13)
        TeacherJournal::create([
            'schedule_id' => $schMapel->id, 'kind' => TeacherJournal::KIND_PELAJARAN,
            'class_group_id' => $cgWithAll->id, 'subject_id' => $subMapel->id, 'teacher_id' => $guru->id,
            'date' => '2026-07-13', 'period_start' => 1, 'period_end' => 2,
            'starts_at' => '07:00:00', 'ends_at' => '08:30:00',
            'topic' => 'Dasar Garis', 'activity' => 'Menggambar garis',
            'session_status' => 'held', 'status' => 'signed',
        ]);
        TeacherJournal::create([
            'schedule_id' => $schMapel->id, 'kind' => TeacherJournal::KIND_PELAJARAN,
            'class_group_id' => $cgWithAll->id, 'subject_id' => $subMapel->id, 'teacher_id' => $guru->id,
            'date' => '2026-07-20', 'period_start' => 1, 'period_end' => 2,
            'starts_at' => '07:00:00', 'ends_at' => '08:30:00',
            'session_status' => 'class_activity', 'cocurricular_session_id' => $sess->id, 'status' => 'signed',
        ]);
        TeacherJournal::create([
            'schedule_id' => $schPerwalian->id, 'kind' => TeacherJournal::KIND_PERWALIAN,
            'class_group_id' => $cgWithAll->id, 'subject_id' => $subPerwalian->id, 'teacher_id' => $wali->id,
            'date' => '2026-07-17', 'period_start' => 4, 'period_end' => 5,
            'starts_at' => '09:30:00', 'ends_at' => '11:00:00',
            'topic' => 'Kontrak Belajar', 'activity' => 'Pembinaan kelas',
            'session_status' => 'held', 'status' => 'signed',
        ]);

        // RBAC pada monitoring baru
        $this->actingAs($admin)->get('/monitoring/perwalian')->assertForbidden();
        $this->actingAs($uGuru)->get('/monitoring/perwalian')->assertForbidden();
        $this->actingAs($kepsek)->get('/monitoring/perwalian')->assertOk()->assertDontSee('Export Excel (.xlsx)');
        $this->actingAs($kepsek)->get('/monitoring/perwalian/export')->assertForbidden();
        $this->actingAs($kepsek)->get('/monitoring/cocurricular')->assertOk()->assertDontSee('Export Excel (.xlsx)');
        $this->actingAs($kepsek)->get('/monitoring/cocurricular/export')->assertForbidden();

        // Dashboard menampilkan ringkasan Perwalian & Kokurikuler terpisah
        $this->actingAs($waka)->get('/dashboard?date=2026-07-20')
            ->assertOk()
            ->assertSee('Ringkasan Perwalian')
            ->assertSee('Ringkasan Kokurikuler');

        // Export lama (/monitoring/teachers/export): struktur lama utuh + kolom Kelas Kegiatan di akhir
        $oldExport = $this->actingAs($waka)->get('/monitoring/teachers/export?from=2026-07-13&to=2026-07-24');
        $oldExport->assertOk();
        $tmpOld = tempnam(sys_get_temp_dir(), 'exp_old_') . '.xlsx';
        file_put_contents($tmpOld, $oldExport->streamedContent());
        $ssOld = IOFactory::load($tmpOld);
        $s1 = $ssOld->getSheet(0);
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertStringContainsString('Dicetak pada: ' . now()->translatedFormat('d M Y'), (string) $s1->getCell('A2')->getValue());
        $this->assertSame('NIP / Kode Guru', $s1->getCell('B4')->getValue());
        $this->assertSame('Berhalangan', $s1->getCell('K4')->getValue());
        $this->assertSame('Kelas Kegiatan', $s1->getCell('L4')->getValue());
        $this->assertSame(1, (int) $s1->getCell('L5')->getValue());
        $s2 = $ssOld->getSheet(1);
        $this->assertSame('Validator', $s2->getCell('M1')->getValue());
        $this->assertSame('Kelas Kegiatan', $s2->getCell('N1')->getValue());
        // Rincian tidak memuat perwalian (hanya 2 pelajaran)
        $this->assertNotEmpty($s2->getCell('A3')->getValue());
        $this->assertEmpty($s2->getCell('A4')->getValue());
        @unlink($tmpOld);

        // Export baru Perwalian & Kokurikuler oleh Waka
        $pwExport = $this->actingAs($waka)->get('/monitoring/perwalian/export?from=2026-07-13&to=2026-07-24');
        $pwExport->assertOk();
        $this->assertStringStartsWith('PK', $pwExport->streamedContent());

        $ccExport = $this->actingAs($waka)->get('/monitoring/cocurricular/export?from=2026-07-13&to=2026-07-24');
        $ccExport->assertOk();
        $this->assertStringStartsWith('PK', $ccExport->streamedContent());

        // Antrean validasi mendukung filter jenis dokumen (pelajaran, perwalian, cocurricular_journal)
        $this->actingAs($waka)->get('/journals/validation?status=signed&document_type=cocurricular_journal')
            ->assertOk()
            ->assertSee('Seminar K3 Industri')
            ->assertDontSee('Dasar Garis');

        $this->actingAs($waka)->get('/journals/validation?status=signed&document_type=perwalian')
            ->assertOk()
            ->assertSee('Kontrak Belajar')
            ->assertDontSee('Seminar K3 Industri');

        // Filter log audit mendukung cocurricular_journal
        $this->actingAs($waka)->get('/logs?tab=signoff&document_type=cocurricular_journal')
            ->assertOk()
            ->assertSee('cocurricular_journal');

        // Perwalian performance mendeteksi rombel tanpa guru wali (X TM 2)
        $pwData = app(DashboardKpiService::class)->perwalianPerformance(
            Carbon::parse('2026-07-13'),
            Carbon::parse('2026-08-31'),
            $sem
        );
        $this->assertSame([$cgNoWali->name], $pwData['without_homeroom']->pluck('name')->all());
        $this->assertCount(1, $pwData['stale_guidance']);
    }
}
