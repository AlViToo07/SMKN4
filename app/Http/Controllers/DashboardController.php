<?php

namespace App\Http\Controllers;

use App\Models\CorrectionRequest;
use App\Models\Schedule;
use App\Models\TeacherJournal;
use App\Services\DashboardKpiService;
use App\Services\RoleSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardKpiService $kpiService): View
    {
        $date = Carbon::parse($request->query('date', now()->toDateString()));
        $data = $kpiService->forDate($date);
        $user = $request->user();
        $teacher = $user->teacher;
        $isMonitor = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);

        $myTodaySchedules = collect();
        if ($teacher && $data['semester'] && $data['is_effective_day']) {
            $myTodaySchedules = Schedule::query()
                ->where('semester_id', $data['semester']->id)
                ->where('teacher_id', $teacher->id)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->where('active', true)
                ->with(['classGroup.program', 'subject'])
                ->orderBy('period_start')
                ->get();

            $existing = TeacherJournal::query()
                ->whereIn('schedule_id', $myTodaySchedules->pluck('id'))
                ->whereDate('date', $date->toDateString())
                ->get()
                ->keyBy('schedule_id');

            $myTodaySchedules->each(fn (Schedule $s) => $s->setRelation('todayJournal', $existing->get($s->id)));
        }

        return view('dashboard', [
            'kpi' => $data,
            'selectedDate' => $date,
            'myTodaySchedules' => $myTodaySchedules,
            'isMonitor' => $isMonitor,
            'pendingValidations' => $isMonitor
                ? TeacherJournal::query()->where('status', TeacherJournal::STATUS_SIGNED)->count()
                : 0,
            'pendingCorrections' => $user->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM)
                ? CorrectionRequest::query()->where('status', CorrectionRequest::STATUS_PENDING)->count()
                : 0,
        ]);
    }
}
