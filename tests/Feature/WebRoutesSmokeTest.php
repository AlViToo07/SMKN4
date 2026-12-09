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

    public function test_seeded_roles_can_access_authorized_pages_and_are_blocked_from_unauthorized(): void
    {
        $this->seed(SimpjSeeder::class);

        $admin = User::where('email', 'admin@smkn4.sch.id')->firstOrFail();
        $waka = User::where('email', 'waka@smkn4.sch.id')->firstOrFail();
        $budi = User::where('email', 'budi@smkn4.sch.id')->firstOrFail(); // guru + wali_kelas
        $siti = User::where('email', 'siti@smkn4.sch.id')->firstOrFail(); // guru only

        $this->assertTrue($budi->hasRole('guru'));
        $this->assertTrue($budi->hasRole('wali_kelas'));
        $this->assertTrue($siti->hasRole('guru'));
        $this->assertFalse($siti->hasRole('wali_kelas'));

        $this->get('/login')->assertOk();

        // Admin routes
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/academic')->assertOk();
        $this->actingAs($admin)->get('/admin/teachers')->assertOk();
        $this->actingAs($admin)->get('/admin/class-groups')->assertOk();
        $this->actingAs($admin)->get('/admin/students')->assertOk();
        $this->actingAs($admin)->get('/admin/subjects')->assertOk();
        $this->actingAs($admin)->get('/admin/schedules')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/imports')->assertOk();
        $this->actingAs($admin)->get('/logs')->assertOk();

        // Waka routes
        $this->actingAs($waka)->get('/dashboard')->assertOk();
        $this->actingAs($waka)->get('/journals/validation')->assertOk();
        $this->actingAs($waka)->get('/logs')->assertOk();
        $this->actingAs($waka)->get('/admin/teachers')->assertForbidden();

        // Budi (guru + wali_kelas)
        $this->actingAs($budi)->get('/dashboard')->assertOk();
        $this->actingAs($budi)->get('/attendance/daily')->assertOk();
        $this->actingAs($budi)->get('/attendance/weekly')->assertOk();
        $this->actingAs($budi)->get('/journals')->assertOk();
        $this->actingAs($budi)->get('/journals/create')->assertOk();
        $this->actingAs($budi)->get('/journals/validation')->assertForbidden();

        // Siti (guru only, not wali_kelas)
        $this->actingAs($siti)->get('/attendance/weekly')->assertForbidden();
        $this->actingAs($siti)->get('/attendance/recap')->assertOk();
    }

    public function test_teacher_can_create_new_journal_and_admin_can_only_monitor_and_validate(): void
    {
        $this->seed(SimpjSeeder::class);

        $admin = User::where('email', 'admin@smkn4.sch.id')->firstOrFail();
        $budi = User::where('email', 'budi@smkn4.sch.id')->firstOrFail();
        $classGroup = ClassGroup::firstOrFail();
        $subject = Subject::firstOrFail();
        $schedule = Schedule::firstOrFail();

        // Admin cannot create or save a journal
        $this->actingAs($admin)->get('/journals/create')->assertForbidden();
        $this->actingAs($admin)->post('/journals', [
            'date' => '2026-07-20',
            'class_group_id' => $classGroup->id,
            'subject_id' => $subject->id,
            'period_start' => 4,
            'period_end' => 5,
            'starts_at' => '09:30',
            'ends_at' => '11:00',
            'session_status' => 'held',
            'topic' => 'Test',
            'activity' => 'Test',
        ])->assertForbidden();
        $this->actingAs($admin)->post("/journals/schedule/{$schedule->id}/save", [
            'date' => '2026-07-20',
            'session_status' => 'held',
            'topic' => 'Test',
            'activity' => 'Test',
        ])->assertForbidden();

        // Guru creates a brand new standalone journal and signs it
        $this->actingAs($budi)->post('/journals', [
            'date' => '2026-07-20',
            'class_group_id' => $classGroup->id,
            'subject_id' => $subject->id,
            'period_start' => 4,
            'period_end' => 5,
            'starts_at' => '09:30',
            'ends_at' => '11:00',
            'room' => 'Bengkel 2',
            'session_status' => 'held',
            'topic' => 'Pengukuran Mikrometer',
            'activity' => 'Praktik membaca skala mikrometer',
            'submit_action' => 'sign',
        ])->assertRedirect();

        $journal = TeacherJournal::latest('id')->firstOrFail();
        $this->assertNull($journal->schedule_id);
        $this->assertSame('signed', $journal->status);

        // Admin can monitor and validate the journal, but cannot edit or sign
        $this->actingAs($admin)->get("/journals/{$journal->id}")->assertOk();
        $this->actingAs($admin)->put("/journals/{$journal->id}", [
            'session_status' => 'held',
            'topic' => 'Diubah Admin',
            'activity' => 'Diubah Admin',
        ])->assertForbidden();
        $this->actingAs($admin)->post("/journals/{$journal->id}/sign")->assertForbidden();

        $this->actingAs($admin)->post("/journals/{$journal->id}/validate", [
            'decision' => 'validate',
            'validation_note' => 'Tervalidasi oleh Admin',
        ])->assertRedirect();

        $this->assertSame('validated', $journal->fresh()->status);
    }
}
