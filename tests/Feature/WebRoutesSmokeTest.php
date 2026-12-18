<?php

namespace Tests\Feature;

use App\Models\ClassGroup;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\TeacherJournal;
use App\Models\User;
use Database\Seeders\SimpjSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebRoutesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_roles_can_access_authorized_pages_and_removed_routes_are_404(): void
    {
        $this->seed(SimpjSeeder::class);

        $admin = User::where('email', 'admin@smkn4.sch.id')->firstOrFail();
        $waka = User::where('email', 'waka@smkn4.sch.id')->firstOrFail();
        $kepsek = User::where('email', 'kepsek@smkn4.sch.id')->firstOrFail();
        $budi = User::where('email', 'budi@smkn4.sch.id')->firstOrFail();

        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($waka->hasRole('waka_kurikulum'));
        $this->assertTrue($kepsek->hasRole('kepsek'));
        $this->assertTrue($budi->hasRole('guru'));

        $this->get('/login')->assertOk()->assertSee('data-theme-toggle', false);

        // Admin master data routes
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('data-theme-toggle', false);
        $this->actingAs($admin)->get('/admin/academic')->assertOk();
        $this->actingAs($admin)->get('/admin/teachers')->assertOk();
        $this->actingAs($admin)->get('/admin/class-groups')->assertOk();
        $this->actingAs($admin)->get('/admin/subjects')->assertOk();
        $this->actingAs($admin)->get('/admin/schedules')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/imports')->assertOk();
        $this->actingAs($admin)->get('/logs')->assertOk();
        $this->actingAs($admin)->get('/journals/validation')->assertForbidden();
        $this->actingAs($admin)->get('/monitoring/teachers')->assertForbidden();

        // Waka Kurikulum & Kepsek monitoring & validation routes
        $this->actingAs($waka)->get('/dashboard')->assertOk()->assertSee('data-theme-toggle', false);
        $this->actingAs($waka)->get('/journals')->assertOk();
        $this->actingAs($waka)->get('/journals/validation')->assertOk();
        $this->actingAs($waka)->get('/monitoring/teachers')
            ->assertOk()
            ->assertSee('Export Excel (.xlsx)');
        $exportResponse = $this->actingAs($waka)->get('/monitoring/teachers/export?from=2026-07-13&to=2026-07-24');
        $exportResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('Content-Type')
        );
        $this->assertStringStartsWith('PK', $exportResponse->streamedContent());
        $this->actingAs($waka)->get('/logs')->assertOk();
        $this->actingAs($waka)->get('/admin/teachers')->assertForbidden();

        $this->actingAs($kepsek)->get('/journals/validation')->assertOk()->assertSee('data-theme-toggle', false);
        $this->actingAs($kepsek)->get('/monitoring/teachers')
            ->assertOk()
            ->assertDontSee('Export Excel (.xlsx)');
        $this->actingAs($kepsek)->get('/monitoring/teachers/export')->assertForbidden();
        $this->actingAs($admin)->get('/monitoring/teachers/export')->assertForbidden();
        $this->actingAs($kepsek)->get('/admin/teachers')->assertForbidden();

        // Guru routes
        $this->actingAs($budi)->get('/dashboard')->assertOk()->assertSee('data-theme-toggle', false);
        $this->actingAs($budi)->get('/journals')->assertOk();
        $this->actingAs($budi)->get('/journals/create')->assertOk();
        $this->actingAs($budi)->get('/journals/validation')->assertForbidden();
        $this->actingAs($budi)->get('/monitoring/teachers')->assertForbidden();

        // Attendance & student routes are removed
        $this->actingAs($admin)->get('/admin/students')->assertNotFound();
        $this->actingAs($budi)->get('/attendance/daily')->assertNotFound();
        $this->actingAs($budi)->get('/attendance/weekly')->assertNotFound();
    }

    public function test_teacher_creates_journal_and_waka_or_kepsek_validates_while_admin_cannot(): void
    {
        $this->seed(SimpjSeeder::class);

        $admin = User::where('email', 'admin@smkn4.sch.id')->firstOrFail();
        $waka = User::where('email', 'waka@smkn4.sch.id')->firstOrFail();
        $kepsek = User::where('email', 'kepsek@smkn4.sch.id')->firstOrFail();
        $budi = User::where('email', 'budi@smkn4.sch.id')->firstOrFail();
        $siti = User::where('email', 'siti@smkn4.sch.id')->firstOrFail();
        $classGroup = ClassGroup::firstOrFail();
        $subject = Subject::firstOrFail();
        $schedule = Schedule::firstOrFail();

        // Admin & Waka cannot create or save a journal
        $this->actingAs($admin)->get('/journals/create')->assertForbidden();
        $this->actingAs($waka)->get('/journals/create')->assertForbidden();
        $this->actingAs($waka)->post("/journals/schedule/{$schedule->id}/save", [
            'date' => '2026-07-20',
            'session_status' => 'held',
            'topic' => 'Test',
            'activity' => 'Test',
        ])->assertForbidden();

        // Guru creates a brand new standalone journal; even if posting another teacher_id, it uses logged-in guru's teacher_id
        $this->actingAs($budi)->post('/journals', [
            'date' => '2026-07-20',
            'class_group_id' => $classGroup->id,
            'subject_id' => $subject->id,
            'period_start' => 4,
            'period_end' => 5,
            'starts_at' => '09:30',
            'ends_at' => '11:00',
            'room' => 'Bengkel 2',
            'teacher_id' => $siti->teacher->id,
            'session_status' => 'held',
            'topic' => 'Pengukuran Mikrometer',
            'activity' => 'Praktik membaca skala mikrometer',
            'submit_action' => 'sign',
        ])->assertRedirect();

        $journal = TeacherJournal::latest('id')->firstOrFail();
        $this->assertNull($journal->schedule_id);
        $this->assertSame($budi->teacher->id, $journal->teacher_id);
        $this->assertSame('signed', $journal->status);

        // Admin cannot validate; Waka & Kepsek can monitor and validate
        $this->actingAs($admin)->post("/journals/{$journal->id}/validate", [
            'decision' => 'validate',
        ])->assertForbidden();

        $this->actingAs($kepsek)->post("/journals/{$journal->id}/validate", [
            'decision' => 'validate',
            'validation_note' => 'Tervalidasi sesuai pembelajaran',
        ])->assertRedirect();

        $this->assertSame('validated', $journal->fresh()->status);

        // Waka & Kepsek do NOT see "Ajukan Koreksi ke Kurikulum" button on validated journal, owning Guru DOES
        $this->actingAs($waka)->get("/journals/{$journal->id}")
            ->assertOk()
            ->assertDontSee('Ajukan Koreksi ke Kurikulum');
        $this->actingAs($siti)->get("/journals/{$journal->id}")->assertForbidden();
        $this->actingAs($budi)->get("/journals/{$journal->id}")
            ->assertOk()
            ->assertSee('Ajukan Koreksi ke Kurikulum');

        // Only owning guru can submit correction, and only Waka Kurikulum can decide (Kepsek cannot decide)
        $this->actingAs($waka)->post('/corrections', [
            'document_type' => 'teacher_journal',
            'document_id' => $journal->id,
            'reason' => 'Coba dari waka',
        ])->assertForbidden();

        $this->actingAs($budi)->post('/corrections', [
            'document_type' => 'teacher_journal',
            'document_id' => $journal->id,
            'reason' => 'Salah tulis topik pengukuran',
        ])->assertRedirect();

        $cr = \App\Models\CorrectionRequest::latest('id')->firstOrFail();
        $this->actingAs($kepsek)->post("/corrections/{$cr->id}/decide", [
            'decision' => 'approved',
        ])->assertForbidden();

        $this->actingAs($waka)->post("/corrections/{$cr->id}/decide", [
            'decision' => 'approved',
        ])->assertRedirect();

        $this->assertSame('returned', $journal->fresh()->status);
    }
}
