<?php

namespace App\Http\Controllers;

use App\Models\CorrectionRequest;
use App\Models\Schedule;
use App\Models\TeacherJournal;
use App\Models\WeeklyAttendanceReview;
use App\Services\DashboardKpiService;
use App\Services\RoleSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardKpiService $kpiService): View
    {
        $dateInput = $request->query('date', now()->toDateString());
        $date = Carbon::parse($dateInput);
        $data = $kpiService->forDate($date);
        $user = $request->user();
        $teacher = $user->teacher;

        $myTodaySchedules = collect();
        if ($teacher && $data['semester'] && $data['is_effective_day']) {
            $myTodaySchedules = Schedule::query()
                ->where('semester_id', $data['semester']->id)
                ->where('teacher_id', $teacher->id)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->where('active', true)
                ->with(['classGroup', 'subject'])
                ->orderBy('period_start')
                ->get();

            $existingJournals = TeacherJournal::query()
                ->whereIn('schedule_id', $myTodaySchedules->pluck('id'))
                ->whereDate('date', $date->toDateString())
                ->get()
                ->keyBy('schedule_id');

            $myTodaySchedules->each(function (Schedule $s) use ($existingJournals): void {
                $s->setRelation('todayJournal', $existingJournals->get($s->id));
            });
        }

        $pendingValidations = $user->hasAnyRole([RoleSyncService::ROLE_WAKA_KEPSEK, RoleSyncService::ROLE_ADMIN])
            ? TeacherJournal::query()->where('status', TeacherJournal::STATUS_SIGNED)->count()
            : 0;

        $pendingCorrections = $user->hasAnyRole([RoleSyncService::ROLE_WAKA_KEPSEK, RoleSyncService::ROLE_ADMIN])
            ? CorrectionRequest::query()->where('status', CorrectionRequest::STATUS_PENDING)->count()
            : 0;

        $pendingWeeklyReviews = $teacher
            ? WeeklyAttendanceReview::query()
                ->whereIn('status', [WeeklyAttendanceReview::STATUS_PENDING, WeeklyAttendanceReview::STATUS_NEEDS_CORRECTION])
                ->whereHas('classGroup', fn ($q) => $q->where('homeroom_teacher_id', $teacher->id))
                ->count()
            : 0;

        return view('dashboard', [
            'kpi' => $data,
            'selectedDate' => $date,
            'myTodaySchedules' => $myTodaySchedules,
            'pendingValidations' => $pendingValidations,
            'pendingCorrections' => $pendingCorrections,
            'pendingWeeklyReviews' => $pendingWeeklyReviews,
        ]);
    }
}
