<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Semester;
use App\Models\WeeklyAttendanceReview;
use App\Services\AttendanceRecapService;
use App\Services\RoleSyncService;
use App\Services\SignoffService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WeeklyAttendanceReviewController extends Controller
{
    public function index(Request $request, AttendanceRecapService $recapService): View
    {
        $user = $request->user();
        $weekDate = Carbon::parse($request->query('week_date', now()->toDateString()));
        $weekStart = $weekDate->copy()->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(4);

        $currentYear = AcademicYear::current();
        $canViewAll = $user->hasAnyRole([RoleSyncService::ROLE_ADMIN, RoleSyncService::ROLE_WAKA_KEPSEK]);

        $classGroupsQuery = ClassGroup::query()
            ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
            ->where('active', true)
            ->with(['program', 'homeroomTeacher'])
            ->orderBy('grade')
            ->orderBy('name');

        if (! $canViewAll) {
            $teacherId = $user->teacher?->id;
            $classGroupsQuery->where('homeroom_teacher_id', $teacherId ?? 0);
        }

        $classGroups = $classGroupsQuery->get();

        $selectedClassId = (int) $request->query('class_group_id', $classGroups->first()?->id ?? 0);
        $selectedClass = $classGroups->firstWhere('id', $selectedClassId) ?? $classGroups->first();

        $review = null;
        $dailyAttendances = collect();
        $recap = collect();

        if ($selectedClass) {
            $review = WeeklyAttendanceReview::query()->firstOrCreate(
                [
                    'class_group_id' => $selectedClass->id,
                    'week_start' => $weekStart->toDateString(),
                ],
                [
                    'week_end' => $weekEnd->toDateString(),
                    'status' => WeeklyAttendanceReview::STATUS_PENDING,
                ]
            );
            $review->load(['reviewer', 'signoffLogs.user']);

            $dailyAttendances = $selectedClass->dailyAttendances()
                ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->with('responsibleTeacher')
                ->orderBy('date')
                ->get();

            $recap = $recapService->recapForRange($selectedClass, $weekStart, $weekEnd);
        }

        return view('attendance.weekly.index', [
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'classGroups' => $classGroups,
            'selectedClass' => $selectedClass,
            'review' => $review,
            'dailyAttendances' => $dailyAttendances,
            'recap' => $recap,
        ]);
    }

    public function decide(
        Request $request,
        WeeklyAttendanceReview $weeklyReview,
        SignoffService $signoffService
    ): RedirectResponse {
        $user = $request->user();
        $isAllowed = $user->hasAnyRole([RoleSyncService::ROLE_ADMIN, RoleSyncService::ROLE_WAKA_KEPSEK])
            || ($user->teacher && $weeklyReview->classGroup?->homeroom_teacher_id === $user->teacher->id);

        if (! $isAllowed) {
            abort(403, 'Hanya wali kelas rombel terkait, Waka, atau Admin yang dapat mengesahkan rekap mingguan.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approve,needs_correction'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $signoffService->reviewWeeklyAttendance(
            $weeklyReview,
            $user,
            $validated['decision'],
            $validated['note'] ?? null,
            $request->ip()
        );

        $message = $validated['decision'] === 'approve'
            ? 'Rekap mingguan disahkan. Seluruh absensi harian minggu ini menjadi final.'
            : 'Permintaan koreksi mingguan dikirim ke guru pengisi absensi.';

        return back()->with('success', $message);
    }

    public function semesterRecap(Request $request, AttendanceRecapService $recapService): View
    {
        $semesters = Semester::query()->with('academicYear')->orderByDesc('starts_on')->get();
        $selectedSemesterId = (int) $request->query('semester_id', Semester::current()?->id ?? $semesters->first()?->id ?? 0);
        $semester = $semesters->firstWhere('id', $selectedSemesterId);

        $classGroups = ClassGroup::query()
            ->when($semester, fn ($q) => $q->where('academic_year_id', $semester->academic_year_id))
            ->where('active', true)
            ->with('program')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        $selectedClassId = (int) $request->query('class_group_id', $classGroups->first()?->id ?? 0);
        $selectedClass = $classGroups->firstWhere('id', $selectedClassId) ?? $classGroups->first();

        $recap = ($semester && $selectedClass)
            ? $recapService->recapForRange($selectedClass, $semester->starts_on, $semester->ends_on)
            : collect();

        return view('attendance.recap', [
            'semesters' => $semesters,
            'selectedSemester' => $semester,
            'classGroups' => $classGroups,
            'selectedClass' => $selectedClass,
            'recap' => $recap,
        ]);
    }
}
