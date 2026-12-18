<?php

namespace App\Http\Controllers;

use App\Models\CocurricularJournal;
use App\Models\CocurricularSession;
use App\Models\CorrectionRequest;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\TeacherJournal;
use App\Services\CocurricularService;
use App\Services\DashboardKpiService;
use App\Services\RoleSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        DashboardKpiService $kpiService,
        CocurricularService $cocurricularService
    ): View {
        $date = Carbon::parse($request->query('date', now()->toDateString()));
        $user = $request->user();
        $teacher = $user->teacher;
        $isMonitor = $user->hasAnyRole(RoleSyncService::MONITOR_ROLES);
        $isAdmin = $user->hasRole(RoleSyncService::ROLE_ADMIN);

        // Hanya hitung KPI sekolah penuh untuk Monitor & Admin; guru cukup menerima konteks hari efektif
        $data = ($isMonitor || $isAdmin)
            ? $kpiService->forDate($date)
            : $kpiService->effectiveDayContext($date);

        $holidayDates = $data['holiday_dates'] ?? [];
        $dateStr = $date->toDateString();

        $myTodaySchedules = collect();
        $replacedTodaySchedules = collect();
        $myCocurricularJournals = collect();
        if ($teacher) {
            $myCocurricularJournals = CocurricularJournal::query()
                ->whereDate('date', $dateStr)
                ->where('teacher_id', $teacher->id)
                ->with(['classGroups', 'activityMaster'])
                ->orderBy('starts_at')
                ->get();
        }
        if ($teacher && $data['semester'] && $data['is_effective_day']) {
            $rawSchedules = Schedule::query()
                ->where('semester_id', $data['semester']->id)
                ->where('teacher_id', $teacher->id)
                ->where('day_of_week', $date->dayOfWeekIso)
                ->where('active', true)
                ->with(['classGroup.program', 'subject', 'semester', 'replacedBySchedules.semester'])
                ->orderBy('period_start')
                ->get();

            $myTodaySchedules = $rawSchedules
                ->filter(fn (Schedule $s) => $s->occursOn($date, $holidayDates))
                ->values();

            $replacedTodaySchedules = $rawSchedules
                ->filter(fn (Schedule $s) => ! $s->isPerwalian() && $s->replacingPerwalianOn($date, $holidayDates) !== null)
                ->values();

            $existing = TeacherJournal::query()
                ->whereIn('schedule_id', $myTodaySchedules->pluck('id'))
                ->whereDate('date', $dateStr)
                ->get()
                ->keyBy('schedule_id');

            $myTodaySchedules->each(fn (Schedule $s) => $s->setRelation('todayJournal', $existing->get($s->id)));
        }

        $perwalianNeedsReviewCount = $isAdmin
            ? Schedule::query()
                ->where('kind', Schedule::KIND_PERWALIAN)
                ->where('active', true)
                ->whereNotNull('replaces_schedule_id')
                ->with('replacedScheduleWithTrashed')
                ->get()
                ->filter(fn (Schedule $s) => $s->needsReplacementReview())
                ->count()
            : 0;

        $displacedLessons = $isMonitor
            ? $cocurricularService->potentiallyDisplacedLessons($date, $data['semester'], $holidayDates)
            : collect();

        $perwalianSummary = $isMonitor
            ? $kpiService->perwalianSummaryForDate($date, $data['semester'], $holidayDates)
            : null;
        $cocurricularSummary = $isMonitor
            ? $kpiService->cocurricularSummaryForDate($date, $data['semester'])
            : null;
        $cancelledActivityJournalsCount = $isMonitor
            ? TeacherJournal::query()
                ->where('session_status', TeacherJournal::SESSION_CLASS_ACTIVITY)
                ->whereHas('cocurricularSession', fn ($q) => $q->where('status', CocurricularSession::STATUS_CANCELLED))
                ->count()
            : 0;

        $pendingValidations = $isMonitor
            ? TeacherJournal::query()->where('status', TeacherJournal::STATUS_SIGNED)->count()
                + CocurricularJournal::query()->where('status', CocurricularJournal::STATUS_SIGNED)->count()
            : 0;

        return view('dashboard', [
            'kpi' => $data,
            'selectedDate' => $date,
            'myTodaySchedules' => $myTodaySchedules,
            'replacedTodaySchedules' => $replacedTodaySchedules,
            'myCocurricularJournals' => $myCocurricularJournals,
            'displacedLessons' => $displacedLessons,
            'perwalianSummary' => $perwalianSummary,
            'cocurricularSummary' => $cocurricularSummary,
            'cancelledActivityJournalsCount' => $cancelledActivityJournalsCount,
            'isMonitor' => $isMonitor,
            'perwalianNeedsReviewCount' => $perwalianNeedsReviewCount,
            'pendingValidations' => $pendingValidations,
            'pendingCorrections' => $user->hasRole(RoleSyncService::ROLE_WAKA_KURIKULUM)
                ? CorrectionRequest::query()->where('status', CorrectionRequest::STATUS_PENDING)->count()
                : 0,
        ]);
    }
}
